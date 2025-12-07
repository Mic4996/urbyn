<?php

namespace App\Command\Setup\Modules;

use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Command\Setup\AbstractSetupModule;
use App\Entity\UserConsole;
use App\Provider\AppProvider;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleLogger;
use App\Service\UserConsoleManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpKernel\KernelInterface;

#[AutoconfigureTag('setup.module')]
class ClearTicketsModule extends AbstractSetupModule
{
    private const ALLOWED_ENVS = ['dev', 'test'];
    
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserConsoleLogger $logger,
        private readonly KernelInterface $kernel,
        AppProvider $appProvider, 
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string
    {
        return 'clear_tickets';
    }

    public function getLabel(): string
    {
        return 'Limpar Todos os Tickets de Suporte (APENAS DEV/TEST)';
    }

    /**
     * Restringe a execução do módulo apenas para ambientes de desenvolvimento e teste.
     */
    public function isAvailable(): bool
    {
        $currentEnv = $this->kernel->getEnvironment();
        return in_array($currentEnv, self::ALLOWED_ENVS);
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->title('🗑️  Limpeza de Tickets');
        $io->note('Esta ação removerá TODOS os tickets e só está disponível em ' . implode(' e ', self::ALLOWED_ENVS) . '.');

        // Exigir a senha do console para uma operação destrutiva
        if (!$this->confirmPassword($command, $io, $input, $output, $userConsole, $this->logger)) {
            $io->error('Limpeza de Tickets cancelada devido à falha na confirmação de senha.');
            return;
        }
        
        // Confirmação para evitar exclusões acidentais
        if (!$io->confirm('⚠️  CONFIRMAÇÃO FINAL: Tem certeza de que deseja remover TODOS os tickets do banco de dados?', false)) {
            $io->note('Operação cancelada.');
            
            // LOG DE AUDITORIA: CANCELAMENTO
            $this->logger->log($userConsole, 'TICKETS_CLEAR_CANCELLED', 'Limpeza de tickets cancelada pelo usuário após autenticação.');
            return;
        }

        try {
            // Obtém o repositório da entidade Ticket
            $ticketRepository = $this->entityManager->getRepository(SupportTicket::class);
            $tickets = $ticketRepository->findAll();

            if (empty($tickets)) {
                $io->warning('Nenhum ticket encontrado para ser removido.');
                return;
            }

            $count = count($tickets);
            $io->progressStart($count);

            // Remove cada ticket encontrado
            foreach ($tickets as $ticket) {
                $this->entityManager->remove($ticket);
                $io->progressAdvance();
            }

            $io->progressFinish();
            $this->entityManager->flush();

            $io->success(sprintf('Todos os %d tickets foram removidos com sucesso!', $count));

            // LOG DE AUDITORIA: SUCESSO
            $this->logger->log($userConsole, 'TICKETS_CLEARED_SUCCESS', sprintf('Remoção de %d tickets concluída com sucesso.', $count));

        } catch (\Throwable $e) {
            $io->error('❌ Erro fatal ao tentar remover tickets: ' . $e->getMessage());

            // LOG DE AUDITORIA: FALHA FATAL
            $this->logger->log($userConsole, 'TICKETS_CLEAR_FAILURE', sprintf('Erro fatal ao remover tickets. Erro: %s', $e->getMessage()));
        }
    }
}