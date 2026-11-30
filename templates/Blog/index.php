<?php
/**
 * Plain default. A host restyles it with templates/plugin/TheMusicDev/Blog/Blog/index.php.
 *
 * @var \Cake\View\View $this
 * @var iterable<\TheMusicDev\Blog\Model\Entity\Article> $articles
 * @var string|null $kind
 * @var string|null $name
 */
?>
<h1><?= h($name ?? 'Blog') ?></h1>
<ul>
    <?php foreach ($articles as $article) : ?>
        <li><?= $this->Html->link($article->title, ['_name' => 'blog.view', 'slug' => $article->slug]) ?></li>
    <?php endforeach; ?>
</ul>
<?= $this->Paginator->prev('Newer') ?>
<?= $this->Paginator->next('Older') ?>
