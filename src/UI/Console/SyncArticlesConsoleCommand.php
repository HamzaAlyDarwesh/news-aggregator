<?php

declare(strict_types=1);

namespace App\UI\Console;

use App\Application\Article\Command\SyncArticlesCommand;
use App\Application\Article\Handler\SyncArticlesHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:articles:sync',
    description: 'Synchronize articles from GNews API'
)]
final class SyncArticlesConsoleCommand extends Command
{
    public function __construct(
        private readonly SyncArticlesHandler $handler
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('keyword', 'k', InputOption::VALUE_OPTIONAL, 'Search keyword')
            ->addOption('lang', 'l', InputOption::VALUE_OPTIONAL, 'Language code (e.g., en, fr)')
            ->addOption('from', null, InputOption::VALUE_OPTIONAL, 'From date (YYYY-MM-DD)')
            ->addOption('to', null, InputOption::VALUE_OPTIONAL, 'To date (YYYY-MM-DD)')
            ->addOption('page-limit', 'p', InputOption::VALUE_OPTIONAL, 'Maximum number of pages to fetch', '1')
            ->addOption('page-size', 's', InputOption::VALUE_OPTIONAL, 'Number of articles per page', '10');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $keyword = $input->getOption('keyword');
        $language = $input->getOption('lang');
        $fromDate = $input->getOption('from');
        $toDate = $input->getOption('to');
        $pageLimit = (int) ($input->getOption('page-limit') ?? 1);
        $pageSize = (int) ($input->getOption('page-size') ?? 10);

        $io->title('Article Synchronization');
        $io->info('Starting synchronization with the following parameters:');
        $io->table(
            ['Parameter', 'Value'],
            [
                ['Keyword', $keyword ?? 'None'],
                ['Language', $language ?? 'None'],
                ['From Date', $fromDate ?? 'None'],
                ['To Date', $toDate ?? 'None'],
                ['Page Limit', (string) $pageLimit],
                ['Page Size', (string) $pageSize],
            ]
        );

        try {
            $command = new SyncArticlesCommand(
                $keyword,
                $language,
                $fromDate,
                $toDate,
                $pageLimit,
                $pageSize
            );

            $totalSynced = $this->handler->handle($command);

            $io->success(sprintf('Successfully synchronized %d articles', $totalSynced));

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error('Synchronization failed: ' . $e->getMessage());

            if ($output->isVerbose()) {
                $io->writeln($e->getTraceAsString());
            }

            return Command::FAILURE;
        }
    }
}
