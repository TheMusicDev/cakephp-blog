<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Model\Table;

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
        ]);
    }
}
