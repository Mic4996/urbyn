<?php
// src/Command/ClearTicketsCommand.php

namespace App\Command;

use App\Bundles\SupportBundle\Entity\SupportTicket;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ticket:clear-all',
    description: 'Remove todos os tickets do banco de dados para fins de desenvolvimento.',
)]
class ClearTicketsCommand extends Command
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Limpeza de Tickets');
        
        // Pergunta de confirmação para evitar exclusões acidentais
        if (!$io->confirm('Tem certeza de que deseja remover TODOS os tickets do banco de dados?', false)) {
            $io->note('Operação cancelada.');
            return Command::SUCCESS;
        }

        // Obtém o repositório da entidade Ticket
        $ticketRepository = $this->entityManager->getRepository(SupportTicket::class);
        $tickets = $ticketRepository->findAll();

        if (empty($tickets)) {
            $io->warning('Nenhum ticket encontrado para ser removido.');
            return Command::SUCCESS;
        }

        $io->progressStart(count($tickets));

        // Remove cada ticket encontrado
        foreach ($tickets as $ticket) {
            $this->entityManager->remove($ticket);
            $io->progressAdvance();
        }

        $io->progressFinish();
        $this->entityManager->flush();

        $io->success(sprintf('Todos os %d tickets foram removidos com sucesso!', count($tickets)));

        return Command::SUCCESS;
    }
}
