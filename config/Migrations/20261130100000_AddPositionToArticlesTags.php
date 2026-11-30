<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddPositionToArticlesTags extends BaseMigration
{
    /**
     * Keeps tags in the order the article lists them.
     *
     * @return void
     */
    public function change(): void
    {
        $this->table('articles_tags')
            ->addColumn('position', 'integer', ['default' => 0])
            ->update();
    }
}
