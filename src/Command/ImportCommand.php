<?php
declare(strict_types=1);

namespace TheMusicDev\Blog\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Core\Configure;
use RuntimeException;
use TheMusicDev\Blog\Import\ArticleImporter;
use TheMusicDev\Blog\Import\ArticleReader;

/**
 * `bin/cake blog import`
 */
class ImportCommand extends Command
{
    /**
     * @return string
     */
    public static function defaultName(): string
    {
        return 'blog import';
    }

    /**
     * @param \Cake\Console\ConsoleOptionParser $parser Parser.
     * @return \Cake\Console\ConsoleOptionParser
     */
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription('Import changed Markdown articles, drafts included, into the database.')
            ->addOption('force', ['help' => 'Import unchanged articles too', 'boolean' => true]);
    }

    /**
     * @param \Cake\Console\Arguments $args Arguments.
     * @param \Cake\Console\ConsoleIo $io Console IO.
     * @return int
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $host = (string)parse_url((string)Configure::read('App.fullBaseUrl'), PHP_URL_HOST);
        if ($host === '') {
            $io->error('Set APP_FULL_BASE_URL: it tells links to this site from links elsewhere.');

            return static::CODE_ERROR;
        }
        $authorsKey = Configure::read('Blog.authorsKey');
        $reader = new ArticleReader(
            (string)Configure::read('Blog.source'),
            $host,
            (string)Configure::read('Blog.mediaUrl'),
            (string)Configure::read('Blog.defaultAuthor'),
            $authorsKey === null ? null : array_map('strval', array_keys((array)Configure::read($authorsKey))),
        );

        try {
            $report = (new ArticleImporter($reader, (string)Configure::read('Blog.mediaDir')))
                ->import((bool)$args->getOption('force'));
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());

            return static::CODE_ERROR;
        }

        foreach (['added', 'updated', 'removed'] as $what) {
            foreach ($report[$what] as $slug) {
                $io->out("  $what: $slug");
            }
        }
        $io->success(sprintf(
            'Added %d, updated %d, removed %d, unchanged %d.',
            count($report['added']),
            count($report['updated']),
            count($report['removed']),
            $report['unchanged'],
        ));

        return static::CODE_SUCCESS;
    }
}
