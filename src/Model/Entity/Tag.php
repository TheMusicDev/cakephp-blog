<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $name
 */
class Tag extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = ['name' => true];
}
