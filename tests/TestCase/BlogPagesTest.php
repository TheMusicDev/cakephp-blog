<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Test\TestCase;

use Cake\Core\Configure;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Filesystem;
use TheMusicDev\Blog\Import\ArticleImporter;
use TheMusicDev\Blog\Import\ArticleReader;

/**
 * The blog pages against the plugin's own plain templates. Standalone this runs on the tiny tests/test_app; in the
 * host the host restyles the templates, so assertions here must not depend on either styling.
 */
class BlogPagesTest extends TestCase
{
    use IntegrationTestTrait;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = TMP . 'tests' . DS . 'blog-pages';
        $this->clear();
        $this->article('first', 'First', '2026-01-03', 'tags: [hdd, ssd]');
        $this->article('second', 'Second', '2026-01-02', 'tags: [hdd]');
        $this->article('third', 'Third', '2026-01-01', 'tags: [hdd]');
        $this->article('secret', 'Secret', '2026-01-04', 'tags: [hdd]', 'draft');
        $reader = new ArticleReader("{$this->dir}/src", 'localhost', '/media/blog');
        (new ArticleImporter($reader, "{$this->dir}/media"))->import();
    }

    protected function tearDown(): void
    {
        $this->clear();
        parent::tearDown();
    }

    public function testListsShowOnlyPublished(): void
    {
        foreach (['/blog', '/blog/category/guides', '/blog/tag/hdd'] as $path) {
            $this->get($path);
            $this->assertResponseOk($path);
            $this->assertResponseContains('href="/blog/first"', $path);
            $this->assertResponseNotContains('/blog/secret', $path);
        }

        $this->get('/blog/tag/ssd');
        $this->assertResponseOk();
    }

    public function testAnArticlePageAndItsDrafts(): void
    {
        $this->get('/blog/first');
        $this->assertResponseOk();
        $this->assertResponseContains('First');
        $this->assertResponseNotContains('Secret');

        foreach (['/blog/secret', '/blog/nothing'] as $path) {
            $this->get($path);
            $this->assertResponseCode(404, $path);
        }
    }

    public function testPagesAreTheirOwnAddress(): void
    {
        Configure::write('Blog.perPage', 2);
        $this->get('/blog');
        $this->assertResponseNotContains('Third');
        $this->get('/blog?page=2');
        $this->assertResponseContains('Third');
        $this->get('/blog?page=9');
        $this->assertResponseCode(404);
    }

    public function testAListNobodyUsesIsNotFound(): void
    {
        foreach (['/blog/tag/nothing', '/blog/category/nothing'] as $path) {
            $this->get($path);
            $this->assertResponseCode(404, $path);
        }
    }

    public function testFeed(): void
    {
        $this->get('/blog/feed.xml');
        $this->assertContentType('application/rss+xml');
        $feed = simplexml_load_string((string)($this->_response?->getBody() ?? ''));
        $this->assertNotFalse($feed);
        $this->assertCount(3, $feed->channel->item);
        $this->assertSame('First', (string)$feed->channel->item[0]->title);
        $this->assertStringEndsWith('/blog/first', (string)$feed->channel->item[0]->link);
    }

    private function article(
        string $slug,
        string $title,
        string $date,
        string $extra,
        string $status = 'published',
        string $body = 'Text.',
    ): void {
        mkdir("{$this->dir}/src/$slug", 0777, true);
        file_put_contents(
            "{$this->dir}/src/$slug/index.md",
            "---\ntitle: $title\ndescription: About $slug\ndate: $date 00:00:00\nstatus: $status\ncategory: guides\n$extra\n---\n$body\n",
        );
    }

    private function clear(): void
    {
        (new Filesystem())->deleteDir($this->dir);
        /** @var \Cake\Database\Connection $db */
        $db = ConnectionManager::get('default');
        foreach (['articles_tags', 'articles', 'tags'] as $table) {
            $db->execute("DELETE FROM $table");
        }
    }
}
