<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Controller;

use Cake\Controller\Controller;
use Cake\Core\Configure;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;
use Cake\Routing\Router;

/**
 * The public blog pages. Drafts are never shown here.
 *
 * Sets no cookie and reads no session, so the pages can be cached.
 */
class BlogController extends Controller
{
    /**
     * @return void
     */
    public function index(): void
    {
        $this->list($this->published(), null, null);
    }

    /**
     * @param string $name Category.
     * @return void
     */
    public function category(string $name): void
    {
        $this->list($this->published()->where(['Articles.category' => $name]), 'category', $name);
    }

    /**
     * @param string $name Tag.
     * @return void
     */
    public function tag(string $name): void
    {
        $query = $this->published()->matching('Tags', fn(SelectQuery $q) => $q->where(['Tags.name' => $name]));
        $this->list($query, 'tag', $name);
    }

    /**
     * @param string $slug Article address.
     * @return void
     */
    public function view(string $slug): void
    {
        /** @var \TheMusicDev\Blog\Model\Table\ArticlesTable $articles */
        $articles = $this->fetchTable('TheMusicDev/Blog.Articles');
        /** @var \TheMusicDev\Blog\Model\Entity\Article $article */
        $article = $this->published()->where(['Articles.slug' => $slug])->firstOrFail();

        $this->set(['article' => $article, 'related' => $articles->related($article)]);
    }

    /**
     * RSS 2.0: title, summary and link of each published article, newest first.
     *
     * @return \Cake\Http\Response
     */
    public function feed(): Response
    {
        $text = fn(string $value) => htmlspecialchars($value, ENT_XML1);
        $items = '';
        /** @var \TheMusicDev\Blog\Model\Entity\Article $article */
        foreach ($this->published()->all() as $article) {
            $link = $text(Router::url(['_name' => 'blog.view', 'slug' => $article->slug], true));
            $items .= "    <item>\n"
                . '      <title>' . $text($article->title) . "</title>\n"
                . "      <link>$link</link>\n"
                . "      <guid>$link</guid>\n"
                . '      <pubDate>' . gmdate(DATE_RSS, (int)strtotime($article->published_on->format('Y-m-d') . ' UTC'))
                . "</pubDate>\n"
                . '      <description>' . $text($article->description) . "</description>\n"
                . "    </item>\n";
        }

        $body = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">' . "\n"
            . "  <channel>\n"
            . '    <title>' . $text((string)Configure::read('Blog.feed.title')) . "</title>\n"
            . '    <link>' . $text(Router::url(['_name' => 'blog.index'], true)) . "</link>\n"
            . '    <atom:link href="' . $text(Router::url(['_name' => 'blog.feed'], true))
            . '" rel="self" type="application/rss+xml"/>' . "\n"
            . '    <description>' . $text((string)Configure::read('Blog.feed.description')) . "</description>\n"
            . "    <language>en-us</language>\n"
            . $items
            . "  </channel>\n</rss>\n";

        return $this->response->withType('rss')->withStringBody($body);
    }

    /**
     * @return \Cake\ORM\Query\SelectQuery<\Cake\Datasource\EntityInterface>
     */
    private function published(): SelectQuery
    {
        return $this->fetchTable('TheMusicDev/Blog.Articles')->find('published');
    }

    /**
     * A page of articles. A category or tag nobody uses, or a page past the end, is a 404.
     *
     * @param \Cake\ORM\Query\SelectQuery<\Cake\Datasource\EntityInterface> $query Which articles.
     * @param string|null $kind `category`, `tag` or null for all.
     * @param string|null $name Its name.
     * @return void
     */
    private function list(SelectQuery $query, ?string $kind, ?string $name): void
    {
        $perPage = (int)Configure::read('Blog.perPage');
        // Only `page` may come from the address, so nothing else makes a second address for a list.
        $articles = $this->paginate($query, [
            'limit' => $perPage,
            'maxLimit' => $perPage,
            'allowedParameters' => ['page'],
        ]);
        if ($kind !== null && count($articles) === 0) {
            throw new NotFoundException();
        }
        $this->set(compact('articles', 'kind', 'name'));
        $this->viewBuilder()->setTemplate('index');
    }
}
