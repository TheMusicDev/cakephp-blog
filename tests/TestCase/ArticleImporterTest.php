<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Test\TestCase;

use Cake\TestSuite\TestCase;
use Cake\Utility\Filesystem;
use RuntimeException;
use TheMusicDev\Blog\Import\ArticleImporter;
use TheMusicDev\Blog\Import\ArticleReader;

class ArticleImporterTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = TMP . 'tests' . DS . 'blog-import';
        (new Filesystem())->deleteDir($this->dir);
        mkdir("{$this->dir}/src", 0777, true);
        $this->clear();
    }

    protected function tearDown(): void
    {
        $this->clear();
        (new Filesystem())->deleteDir($this->dir);
        parent::tearDown();
    }

    public function testImportsOnlyWhatChangedAndKeepsIds(): void
    {
        $this->article('first', "title: First\ntags: [hdd, ssd]\nimage: p.png\nimage_alt: P", '![p](p.png) [x](https://other.test/)');
        file_put_contents("{$this->dir}/src/first/p.png", 'one');
        $this->article('second', "title: Second\ntags: [hdd]\nstatus: draft");

        $this->assertSame(
            ['added' => ['first', 'second'], 'updated' => [], 'removed' => [], 'unchanged' => 0],
            $this->importer()->import(),
        );
        $articles = $this->fetchTable('TheMusicDev/Blog.Articles');
        $first = $articles->find()->contain('Tags')->where(['slug' => 'first'])->firstOrFail();
        $this->assertSame('/media/blog/first/p.png', $first->get('image'));
        $this->assertStringContainsString('<img src="/media/blog/first/p.png"', $first->get('body_html'));
        $this->assertStringContainsString('target="_blank"', $first->get('body_html'));
        $this->assertFalse($first->get('draft'));
        $this->assertTrue($articles->find()->where(['slug' => 'second'])->firstOrFail()->get('draft'));
        $this->assertSame(['hdd', 'ssd'], array_column($first->get('tags'), 'name'));
        $this->assertStringEqualsFile("{$this->dir}/media/first/p.png", 'one');

        $this->assertSame(2, $this->importer()->import()['unchanged']);
        $this->assertSame(['first', 'second'], $this->importer()->import(true)['updated']);

        // Only a picture changed.
        file_put_contents("{$this->dir}/src/first/p.png", 'two');
        $this->assertSame(['first'], $this->importer()->import()['updated']);
        $this->assertStringEqualsFile("{$this->dir}/media/first/p.png", 'two');

        // Lost pictures are copied again.
        (new Filesystem())->deleteDir("{$this->dir}/media/first");
        $this->assertSame(['first'], $this->importer()->import()['updated']);
        $this->assertFileExists("{$this->dir}/media/first/p.png");

        // Tags keep the article's order, also when only the order changes.
        $this->article('first', "title: First\ntags: [ssd, hdd]");
        $this->importer()->import();
        $reordered = $articles->find()->contain('Tags')->where(['slug' => 'first'])->firstOrFail();
        $this->assertSame(['ssd', 'hdd'], array_column($reordered->get('tags'), 'name'));

        $this->article('first', "title: Renamed\ntags: [nvme]");
        $this->importer()->import();
        $again = $articles->find()->contain('Tags')->where(['slug' => 'first'])->firstOrFail();
        $this->assertSame($first->get('id'), $again->get('id'));
        $this->assertSame('Renamed', $again->get('title'));
        $this->assertSame(['nvme'], array_column($again->get('tags'), 'name'));

        (new Filesystem())->deleteDir("{$this->dir}/src/first");
        $this->assertSame(['first'], $this->importer()->import()['removed']);
        $this->assertSame(1, $articles->find()->count());
        $this->assertDirectoryDoesNotExist("{$this->dir}/media/first");
        // "ssd" and "nvme" went with it; "hdd" is still used.
        $names = $this->fetchTable('TheMusicDev/Blog.Tags')->find()->all()->extract('name')->toList();
        $this->assertSame(['hdd'], $names);
    }

    public function testPicturesOpenAloneAndHeadingsHaveAddresses(): void
    {
        $this->article('long', 'title: Long', "![p](p.png) [![q](p.png)](https://other.test/)\n\n## A & B\n\n## A & B");
        file_put_contents("{$this->dir}/src/long/p.png", 'one');
        $this->importer()->import();

        $html = $this->fetchTable('TheMusicDev/Blog.Articles')->find()->firstOrFail()->get('body_html');
        $this->assertStringContainsString('<a class="zoom" href="/media/blog/long/p.png"><img', $html);
        $this->assertSame(1, substr_count($html, 'class="zoom"'), 'a linked picture keeps its own link');
        $this->assertStringContainsString('<h2 id="a-b">A &amp; B</h2>', $html);
        $this->assertStringContainsString('<h2 id="a-b-2">', $html);
    }

    public function testDatesKeepTheirTimeInUtc(): void
    {
        $this->article('timed', "title: Timed\nupdated: 2026-01-03T10:30:00-05:00");
        $this->importer()->import();

        $row = $this->fetchTable('TheMusicDev/Blog.Articles')->find()->firstOrFail();
        $this->assertSame('2026-01-02 00:00:00', $row->get('published_on')->format('Y-m-d H:i:s'));
        $this->assertSame('2026-01-03 15:30:00', $row->get('updated_on')->format('Y-m-d H:i:s'));
    }

    public function testDateWithoutTimeFails(): void
    {
        $this->article('bare', "title: Bare\nupdated: 2026-01-03");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('bare: updated must be YYYY-MM-DD HH:MM:SS');
        $this->importer()->import();
    }

    public function testOneBrokenArticleChangesNothing(): void
    {
        $this->article('good', 'title: Good');
        $this->importer()->import();

        $this->article('good', 'title: Changed');
        $this->article('bad', 'title: Bad', '![missing](nope.png)');
        $this->article('worse', "title: Worse\nauthor: nobody");

        try {
            $this->importer()->import();
            $this->fail('A broken article must stop the import');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('bad: image not found: nope.png', $e->getMessage());
            $this->assertStringContainsString('worse: unknown author: nobody', $e->getMessage());
        }
        $articles = $this->fetchTable('TheMusicDev/Blog.Articles');
        $this->assertSame(['Good'], $articles->find()->all()->extract('title')->toList());
    }

    public function testMissingSourceFolderRemovesNothing(): void
    {
        $this->article('good', 'title: Good');
        $this->importer()->import();
        (new Filesystem())->deleteDir("{$this->dir}/src");

        try {
            $this->importer()->import();
            $this->fail('A missing folder must not read as no articles');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('No article folder', $e->getMessage());
        }
        $this->assertSame(1, $this->fetchTable('TheMusicDev/Blog.Articles')->find()->count());
    }

    private function clear(): void
    {
        $this->fetchTable('TheMusicDev/Blog.Articles')->deleteAll([]);
        $this->fetchTable('TheMusicDev/Blog.Tags')->deleteAll([]);
    }

    private function article(string $slug, string $meta, string $body = 'Text.'): void
    {
        $folder = "{$this->dir}/src/$slug";
        is_dir($folder) || mkdir($folder);
        $status = str_contains($meta, 'status:') ? '' : "status: published\n";
        file_put_contents(
            "$folder/index.md",
            "---\n$meta\n{$status}description: About it\ndate: 2026-01-02 00:00:00\ncategory: guides\n---\n$body\n",
        );
    }

    private function importer(): ArticleImporter
    {
        $reader = new ArticleReader("{$this->dir}/src", 'site.test', '/media/blog', 'me', ['me']);

        return new ArticleImporter($reader, "{$this->dir}/media");
    }
}
