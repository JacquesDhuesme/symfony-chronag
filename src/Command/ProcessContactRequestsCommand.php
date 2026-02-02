<?php

namespace App\Command;

use App\Enum\ContactRequestStatus;
use App\Repository\ContactRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:process-contact-requests',
    description: 'List and optionally process pending contact requests',
)]
class ProcessContactRequestsCommand extends Command
{
    public function __construct(
        private readonly ContactRequestRepository $contactRequestRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('mark-processed', 'p', InputOption::VALUE_NONE, 'Mark all pending requests as processed');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $pendingRequests = $this->contactRequestRepository->findPending();

        if (empty($pendingRequests)) {
            $io->success('Aucune demande de contact en attente.');
            return Command::SUCCESS;
        }

        $io->title(sprintf('%d demande(s) de contact en attente', count($pendingRequests)));

        $rows = [];
        foreach ($pendingRequests as $request) {
            $rows[] = [
                $request->getId()->toString(),
                $request->getName(),
                $request->getEmail(),
                substr($request->getMessage(), 0, 50) . '...',
                $request->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }

        $io->table(
            ['ID', 'Nom', 'Email', 'Message', 'Date'],
            $rows
        );

        if ($input->getOption('mark-processed')) {
            foreach ($pendingRequests as $request) {
                $request->setStatus(ContactRequestStatus::PROCESSED);
            }
            $this->entityManager->flush();

            $io->success(sprintf('%d demande(s) marquée(s) comme traitée(s).', count($pendingRequests)));
        }

        return Command::SUCCESS;
    }
}
