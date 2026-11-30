<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property string $category
 * @property string $author
 * @property bool $draft
 * @property \Cake\I18n\DateTime $published_on
 * @property \Cake\I18n\DateTime $updated_on
 * @property string|null $image
 * @property string $image_alt
 * @property string $image_credit_html
 * @property string $body_html
 * @property string $hash
 * @property array<\TheMusicDev\Blog\Model\Entity\Tag> $tags
 */
class Article extends Entity
{
    /**
     * Written by the importer only; there are no forms.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = ['*' => true, 'id' => false];
}
