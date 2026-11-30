<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class ArticleDatesToDatetime extends BaseMigration
{
    /**
     * @return void
     */
    public function up(): void
    {
        $this->table('articles')
            ->changeColumn('published_on', 'datetime', ['null' => false])
            ->changeColumn('updated_on', 'datetime', ['null' => false])
            ->update();
    }

    /**
     * Drops the times.
     *
     * @return void
     */
    public function down(): void
    {
        $this->table('articles')
            ->changeColumn('published_on', 'date', ['null' => false])
            ->changeColumn('updated_on', 'date', ['null' => false])
            ->update();
    }
}
