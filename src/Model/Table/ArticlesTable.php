<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use TheMusicDev\Blog\Model\Entity\Article;

/**
 * Articles, filled by `bin/cake blog import`. The files are the only way to edit one.
 */
class ArticlesTable extends Table
{
    /**
     * @param array<string, mixed> $config Table config.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('articles');
        $this->setEntityClass(Article::class);
        $this->addBehavior('Timestamp');
        $this->belongsToMany('Tags', [
            'className' => 'TheMusicDev/Blog.Tags',
            'joinTable' => 'articles_tags',
            'foreignKey' => 'article_id',
            'targetForeignKey' => 'tag_id',
            // The order the article lists them in.
            'sort' => ['ArticlesTags.position' => 'ASC'],
        ]);
    }

    /**
     * What visitors may see, newest first.
     *
     * @param \Cake\ORM\Query\SelectQuery<\TheMusicDev\Blog\Model\Entity\Article> $query Query.
     * @return \Cake\ORM\Query\SelectQuery<\TheMusicDev\Blog\Model\Entity\Article>
     */
    public function findPublished(SelectQuery $query): SelectQuery
    {
        return $query
            ->contain('Tags')
            ->where([$this->aliasField('draft') => false])
            ->orderBy([$this->aliasField('published_on') => 'DESC', $this->aliasField('slug') => 'ASC']);
    }

    /**
     * Other published articles: most shared tags first, then same category, then newest.
     *
     * @param \TheMusicDev\Blog\Model\Entity\Article $article With its tags.
     * @param int $limit How many.
     * @return list<\TheMusicDev\Blog\Model\Entity\Article>
     */
    public function related(Article $article, int $limit = 3): array
    {
        // ponytail: scores every published article in PHP; move into SQL if there are thousands.
        /** @var list<\TheMusicDev\Blog\Model\Entity\Article> $others */
        $others = $this->find('published')
            ->where([$this->aliasField('slug') . ' !=' => $article->slug])
            ->all()
            ->toList();
        $names = array_column($article->tags, 'name');
        $score = fn(Article $other) => [
            count(array_intersect($names, array_column($other->tags, 'name'))),
            $other->category === $article->category,
        ];
        usort($others, fn(Article $a, Article $b) => $score($b) <=> $score($a));

        return array_slice($others, 0, $limit);
    }
}
