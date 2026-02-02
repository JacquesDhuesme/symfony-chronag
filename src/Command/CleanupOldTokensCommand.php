<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

#[AsCommand(
    name: 'app:cleanup-old-tokens',
    description: 'Cleanup old JWT tokens and cache files',
)]
class CleanupOldTokensCommand extends Command
{
    public function __construct(
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('days', 'd', InputOption::VALUE_REQUIRED, 'Delete files older than X days', '30')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only show what would be deleted');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = $input->getOption('dry-run');
        $days = (int) $input->getOption('days');

        $cacheDir = $this->projectDir . '/var/cache';
        $logDir = $this->projectDir . '/var/log';

        $filesystem = new Filesystem();
        $deletedCount = 0;

        // Clean old cache files
        if (is_dir($cacheDir)) {
            $finder = new Finder();
            $finder->files()->in($cacheDir)->date('before ' . $days . ' days ago');

            foreach ($finder as $file) {
                if ($dryRun) {
                    $io->writeln('Would delete: ' . $file->getRealPath());
                } else {
                    $filesystem->remove($file->getRealPath());
                }
                $deletedCount++;
            }
        }

        // Clean old log files
        if (is_dir($logDir)) {
            $finder = new Finder();
            $finder->files()->in($logDir)->name('*.log')->date('before ' . $days . ' days ago');

            foreach ($finder as $file) {
                if ($dryRun) {
                    $io->writeln('Would delete: ' . $file->getRealPath());
                } else {
                    $filesystem->remove($file->getRealPath());
                }
                $deletedCount++;
            }
        }

        if ($dryRun) {
            $io->info(sprintf('%d fichier(s) seraient supprimé(s).', $deletedCount));
        } else {
            $io->success(sprintf('%d fichier(s) supprimé(s).', $deletedCount));
        }

        return Command::SUCCESS;
    }
}
