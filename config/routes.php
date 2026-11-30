<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Routing\RouteBuilder;

return static function (RouteBuilder $routes): void {
    $routes->plugin('TheMusicDev/Blog', ['path' => '/blog'], static function (RouteBuilder $builder): void {
        $middleware = (array)Configure::read('Blog.routeMiddleware');
        if ($middleware !== []) {
            $builder->applyMiddleware(...$middleware);
        }
        $name = '[a-z0-9]+(-[a-z0-9]+)*';
        $builder->connect('/', ['controller' => 'Blog', 'action' => 'index'], ['_name' => 'blog.index']);
        $builder->connect('/feed.xml', ['controller' => 'Blog', 'action' => 'feed'], ['_name' => 'blog.feed']);
        $category = ['controller' => 'Blog', 'action' => 'category'];
        $builder->connect('/category/{name}', $category, ['_name' => 'blog.category'])
            ->setPatterns(['name' => $name])
            ->setPass(['name']);
        $builder->connect('/tag/{name}', ['controller' => 'Blog', 'action' => 'tag'], ['_name' => 'blog.tag'])
            ->setPatterns(['name' => $name])
            ->setPass(['name']);
        $builder->connect('/{slug}', ['controller' => 'Blog', 'action' => 'view'], ['_name' => 'blog.view'])
            ->setPatterns(['slug' => $name])
            ->setPass(['slug']);
    });
};
