<?php
declare(strict_types=1);

// Defaults under the host's `Blog` settings. See README.md.
return [
    'Blog' => [
        // Folder holding one folder per article.
        'source' => ROOT . DS . 'content' . DS . 'blog',
        // Where article pictures are copied, and the address that serves them.
        'mediaDir' => WWW_ROOT . 'media' . DS . 'blog',
        'mediaUrl' => '/media/blog',
        // Author of an article that names none; '' for none.
        'defaultAuthor' => '',
        // Configure key listing the known authors as key => anything; null accepts any name.
        'authorsKey' => null,
        // Registered route middleware to apply to the public pages, such as a cache scope.
        'routeMiddleware' => [],
        'perPage' => 20,
        'feed' => ['title' => 'Blog', 'description' => 'New articles.'],
    ],
];
