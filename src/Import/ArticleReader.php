<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Import;

use DateTimeInterface;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use RuntimeException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads `{source}/{slug}/index.md` and the pictures beside it. Knows nothing
 * about the database.
 */
class ArticleReader
{
    // Raise this when the same files must produce a different row, so every article is imported again.
    private const VERSION = '1';

    private const NAME = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    // Addresses under the blog that are not articles.
    private const RESERVED = ['category', 'tag', 'page'];

    /**
     * @param string $source Folder of article folders.
     * @param string $siteHost Links to other hosts open in a new tab.
     * @param string $mediaUrl Address the pictures are served from.
     * @param string $defaultAuthor Author of an article that names none.
     * @param list<string>|null $authors Known authors, or null to accept any.
     */
    public function __construct(
        private string $source,
        private string $siteHost,
        private string $mediaUrl,
        private string $defaultAuthor = '',
        private ?array $authors = null,
    ) {
    }

    /**
     * @return array<string, string> Slug => folder.
     * @throws \RuntimeException When the source folder is missing, which must not read as "no articles".
     */
    public function folders(): array
    {
        if (!is_dir($this->source)) {
            throw new RuntimeException("No article folder at {$this->source}");
        }
        $folders = [];
        foreach (glob($this->source . '/*', GLOB_ONLYDIR) ?: [] as $folder) {
            $folders[basename($folder)] = $folder;
        }

        return $folders;
    }

    /**
     * @param string $folder Article folder.
     * @return list<string> Its pictures and other files besides the Markdown.
     */
    public function attachments(string $folder): array
    {
        return array_values(array_filter(
            glob($folder . '/*') ?: [],
            fn(string $file) => is_file($file) && !str_ends_with($file, '.md'),
        ));
    }

    /**
     * Changes when any file of the article does, or anything else its row is built from.
     *
     * @param string $folder Article folder.
     * @return string
     */
    public function hash(string $folder): string
    {
        $parts = [self::VERSION, $this->siteHost, $this->mediaUrl, $this->defaultAuthor];
        foreach (glob($folder . '/*') ?: [] as $file) {
            if (is_file($file)) {
                $parts[] = basename($file) . ':' . hash_file('sha256', $file);
            }
        }

        return hash('sha256', implode("\n", $parts));
    }

    /**
     * @param string $slug Folder name, which is the article's address.
     * @param string $folder Article folder.
     * @return array{fields: array<string, mixed>, tags: list<string>}
     * @throws \RuntimeException Listing every problem with the article.
     */
    public function read(string $slug, string $folder): array
    {
        $errors = [];
        $fail = function (string $problem) use (&$errors, $slug): void {
            $errors[] = "$slug: $problem";
        };
        // By reference: an arrow function would keep the list as it is now, empty.
        $stop = function () use (&$errors): RuntimeException {
            return new RuntimeException(implode("\n", $errors));
        };

        if (!preg_match(self::NAME, $slug) || in_array($slug, self::RESERVED, true) || strlen($slug) > 190) {
            $fail('folder name must be lowercase-with-dashes, and not "category", "tag" or "page"');
            throw $stop();
        }
        $text = is_file("$folder/index.md") ? (string)file_get_contents("$folder/index.md") : '';
        if (!preg_match('/\A---\R(.*?)\R---\R(.*)\z/s', $text, $parts)) {
            $fail('index.md with front matter between --- lines is required');
            throw $stop();
        }
        try {
            $meta = Yaml::parse($parts[1], Yaml::PARSE_DATETIME);
        } catch (ParseException $e) {
            $fail('front matter: ' . $e->getMessage());
            throw $stop();
        }
        $meta = is_array($meta) ? $meta : [];

        $status = $meta['status'] ?? null;
        if (!in_array($status, ['draft', 'published'], true)) {
            $fail('status must be draft or published');
        }
        foreach (['title', 'description'] as $field) {
            if (!is_string($meta[$field] ?? null) || trim($meta[$field]) === '') {
                $fail("$field is required");
            }
        }
        $date = $meta['date'] ?? null;
        if (!$date instanceof DateTimeInterface) {
            $fail('date is required, as YYYY-MM-DD');
        }
        $updated = $meta['updated'] ?? $date;
        if (isset($meta['updated']) && !$updated instanceof DateTimeInterface) {
            $fail('updated must be YYYY-MM-DD');
        }
        $tags = $meta['tags'] ?? [];
        foreach (array_merge([$meta['category'] ?? null], is_array($tags) ? $tags : [null]) as $name) {
            if (!is_string($name) || !preg_match(self::NAME, $name)) {
                $fail('category is required; category and tags must be lowercase-with-dashes');
                break;
            }
        }

        $markdown = $this->markdown();
        $html = $markdown->convert($parts[2])->getContent();
        $image = $meta['image'] ?? null;
        if ($image !== null && !is_string($image)) {
            $fail('image must be a file name or an address');
            $image = null;
        }
        preg_match_all('/<img src="([^"]*)"/', $html, $images);
        foreach (array_filter(array_merge($images[1], [$image])) as $src) {
            if (!preg_match('#^(https?:|/)#', $src) && !is_file($folder . '/' . rawurldecode($src))) {
                $fail("image not found: $src");
            }
        }
        $alt = $meta['image_alt'] ?? null;
        if ($image !== null && (!is_string($alt) || trim($alt) === '')) {
            $fail('image_alt is required with image');
        }
        $author = (string)($meta['author'] ?? $this->defaultAuthor);
        if ($author !== '' && $this->authors !== null && !in_array($author, $this->authors, true)) {
            $fail("unknown author: $author");
        }
        if ($errors !== []) {
            throw $stop();
        }

        // Relative picture addresses point at the copies the importer makes.
        $media = "{$this->mediaUrl}/$slug/";
        $html = (string)preg_replace('#<img src="(?!https?:|/)#', '<img src="' . $media, $html);
        if ($image !== null && !preg_match('#^(https?:|/)#', $image)) {
            $image = $media . $image;
        }

        /** @var \DateTimeInterface $date */
        /** @var \DateTimeInterface $updated */
        return [
            'fields' => [
                'slug' => $slug,
                'title' => $meta['title'],
                'description' => $meta['description'],
                'category' => $meta['category'],
                'author' => $author,
                'draft' => $status === 'draft',
                'published_on' => $date->format('Y-m-d'),
                'updated_on' => $updated->format('Y-m-d'),
                'image' => $image,
                'image_alt' => (string)$alt,
                'image_credit_html' => $markdown->convert((string)($meta['image_credit'] ?? ''))->getContent(),
                'body_html' => $html,
            ],
            'tags' => array_values(array_unique($tags)),
        ];
    }

    /**
     * Links to other sites open in a new tab. They keep the referrer, so the
     * other site can see where visitors came from.
     *
     * @return \League\CommonMark\GithubFlavoredMarkdownConverter
     */
    private function markdown(): GithubFlavoredMarkdownConverter
    {
        $converter = new GithubFlavoredMarkdownConverter(['external_link' => [
            'internal_hosts' => $this->siteHost,
            'open_in_new_window' => true,
            'noreferrer' => '',
        ]]);
        $converter->getEnvironment()->addExtension(new ExternalLinkExtension());

        return $converter;
    }
}
