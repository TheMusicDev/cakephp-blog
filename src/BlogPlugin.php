<?php
declare(strict_types=1);

namespace TheMusicDev\Blog;

use Cake\Core\BasePlugin;

/**
 * Blog written as Markdown files, imported into the database.
 */
class BlogPlugin extends BasePlugin
{
    // Loading the plugin gives the site its /blog pages.
    protected bool $routesEnabled = true;
}
