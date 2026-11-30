<?php
declare(strict_types=1);

use Migrations\BaseMigration;
use Migrations\Db\Adapter\MysqlAdapter;

class CreateArticles extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('articles')
            ->addColumn('slug', 'string', ['limit' => 190])
            ->addColumn('title', 'string', ['limit' => 255])
            ->addColumn('description', 'text')
            ->addColumn('category', 'string', ['limit' => 100])
            ->addColumn('author', 'string', ['limit' => 100, 'default' => ''])
            ->addColumn('draft', 'boolean', ['default' => true])
            ->addColumn('published_on', 'date')
            ->addColumn('updated_on', 'date')
            ->addColumn('image', 'string', ['limit' => 500, 'null' => true, 'default' => null])
            ->addColumn('image_alt', 'string', ['limit' => 500, 'default' => ''])
            ->addColumn('image_credit_html', 'text')
            ->addColumn('body_html', 'text', ['limit' => MysqlAdapter::TEXT_MEDIUM])
            // Of the article's whole folder; an unchanged one is not imported again.
            ->addColumn('hash', 'string', ['limit' => 64])
            ->addColumn('created', 'datetime')
            ->addColumn('modified', 'datetime')
            ->addIndex(['slug'], ['unique' => true])
            ->addIndex(['draft', 'published_on'])
            ->addIndex(['category'])
            ->create();

        $this->table('tags')
            ->addColumn('name', 'string', ['limit' => 100])
            ->addIndex(['name'], ['unique' => true])
            ->create();

        $this->table('articles_tags', ['id' => false, 'primary_key' => ['article_id', 'tag_id']])
            ->addColumn('article_id', 'integer')
            ->addColumn('tag_id', 'integer')
            ->addForeignKey('article_id', 'articles', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('tag_id', 'tags', 'id', ['delete' => 'CASCADE'])
            ->create();
    }
}
