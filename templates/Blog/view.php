<?php
/**
 * Plain default. A host restyles it with templates/plugin/TheMusicDev/Blog/Blog/view.php.
 *
 * @var \Cake\View\View $this
 * @var \TheMusicDev\Blog\Model\Entity\Article $article
 */
?>
<article>
    <h1><?= h($article->title) ?></h1>
    <?= $article->body_html ?>
</article>
