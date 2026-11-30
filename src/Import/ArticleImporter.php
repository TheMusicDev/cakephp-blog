<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Import;

use Cake\ORM\Entity;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Utility\Filesystem;
use RuntimeException;

/**
 * Makes the database and the copied pictures match the article folders.
 *
 * Only changed articles are written, rows are updated in place so their ids
 * stay, and one broken article changes nothing.
 */
class ArticleImporter
{
    use LocatorAwareTrait;

    private Filesystem $files;

    /**
     * @param \TheMusicDev\Blog\Import\ArticleReader $reader Reads the folders.
     * @param string $mediaDir Where pictures are copied to.
     */
    public function __construct(private ArticleReader $reader, private string $mediaDir)
    {
        $this->files = new Filesystem();
    }

    /**
     * @param bool $force Import unchanged articles too.
     * @return array{added: list<string>, updated: list<string>, removed: list<string>, unchanged: int}
     * @throws \RuntimeException Listing every problem found; nothing is changed.
     */
    public function import(bool $force = false): array
    {
        /** @var \TheMusicDev\Blog\Model\Table\ArticlesTable $articles */
        $articles = $this->fetchTable('TheMusicDev/Blog.Articles');
        /** @var array<string, \TheMusicDev\Blog\Model\Entity\Article> $existing */
        $existing = $articles->find()->contain('Tags')->all()->indexBy('slug')->toArray();

        $folders = $this->reader->folders();
        $changed = $errors = [];
        $unchanged = 0;
        foreach ($folders as $slug => $folder) {
            $slug = (string)$slug;
            $hash = $this->reader->hash($folder);
            $copied = $this->reader->attachments($folder) === [] || is_dir("{$this->mediaDir}/$slug");
            if (!$force && $copied && isset($existing[$slug]) && $existing[$slug]->hash === $hash) {
                $unchanged++;
                continue;
            }
            try {
                $changed[$slug] = $this->reader->read($slug, $folder) + ['hash' => $hash, 'folder' => $folder];
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($errors !== []) {
            throw new RuntimeException("Nothing imported:\n" . implode("\n", $errors));
        }
        $removed = array_diff_key($existing, $folders);

        // Copy first, so a full disk fails before the database changes.
        $staging = $this->mediaDir . '/.staging';
        $this->files->deleteDir($staging);
        foreach ($changed as $slug => $article) {
            $this->files->mkdir("$staging/$slug");
            foreach ($this->reader->attachments($article['folder']) as $file) {
                if (!copy($file, "$staging/$slug/" . basename($file))) {
                    throw new RuntimeException("Could not copy $file");
                }
            }
        }

        $report = ['added' => [], 'updated' => [], 'removed' => [], 'unchanged' => $unchanged];
        $articles->getConnection()->transactional(function () use ($articles, $existing, $changed, $removed, &$report) {
            foreach ($removed as $slug => $entity) {
                $articles->deleteOrFail($entity);
                $report['removed'][] = (string)$slug;
            }
            foreach ($changed as $slug => $article) {
                $entity = $existing[$slug] ?? $articles->newEmptyEntity();
                $report[isset($existing[$slug]) ? 'updated' : 'added'][] = (string)$slug;
                $entity->patch($article['fields'] + ['hash' => $article['hash']]);
                $entity->set('tags', $this->tags($article['tags']));
                $articles->saveOrFail($entity);
            }
            $this->deleteUnusedTags();

            return true;
        });

        foreach (array_keys($changed) as $slug) {
            $this->files->deleteDir("{$this->mediaDir}/$slug");
            rename("$staging/$slug", "{$this->mediaDir}/$slug");
        }
        foreach (array_keys($removed) as $slug) {
            $this->files->deleteDir("{$this->mediaDir}/$slug");
        }
        $this->files->deleteDir($staging);

        return $report;
    }

    /**
     * @param list<string> $names Tag names.
     * @return list<\Cake\Datasource\EntityInterface> Saved or new tags.
     */
    private function tags(array $names): array
    {
        $tags = $this->fetchTable('TheMusicDev/Blog.Tags');

        return array_map(
            function (string $name, int $position) use ($tags) {
                $tag = $tags->find()->where(['name' => $name])->first()
                    ?? $tags->saveOrFail($tags->newEntity(['name' => $name]));
                $tag->set('_joinData', new Entity(['position' => $position]));

                return $tag;
            },
            $names,
            array_keys($names),
        );
    }

    /**
     * @return void
     */
    private function deleteUnusedTags(): void
    {
        $tags = $this->fetchTable('TheMusicDev/Blog.Tags');
        $used = $tags->getConnection()->selectQuery('tag_id', 'articles_tags');
        $tags->deleteAll(['id NOT IN' => $used]);
    }
}
