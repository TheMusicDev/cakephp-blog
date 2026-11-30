<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Model\Table;

use Cake\ORM\Table;
use TheMusicDev\Blog\Model\Entity\Tag;

/**
 * Tags named in the articles' front matter.
 */
class TagsTable extends Table
{
    /**
     * @param array<string, mixed> $config Table config.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('tags');
        $this->setEntityClass(Tag::class);
        $this->setDisplayField('name');
    }
}
