<?php

namespace App\Bundles\Core\Command;

use App\Bundles\Core\Repository\NotificationRepository;
use App\Command\Cron\CronCommandInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * COMANDO DE LIMPEZA DO PROJETO
 * * Instruções para o Servidor (Crontab):
 * 1. Acesse o terminal do servidor (SSH).
 * 2. Digite: crontab -e
 * 3. Adicione a linha abaixo para rodar todo domingo à meia-noite:
 * 0 0 * * 0 php /caminho/para/o/projeto/bin/console app:notifications:cleanup --days=30 >> /dev/null 2>&1
 */
#[AsCommand(
    name: 'app:notifications:cleanup',
    description: 'Remove notificações antigas para manter a performance da tabela.',
)]
#[AutoconfigureTag('app.cron_command')]
class NotificationCleanupCommand extends Command implements CronCommandInterface
{
    public function __construct(
        private readonly NotificationRepository $notificationRepository
    ) {
        parent::__construct();
    }

    // --- Implementação da CronCommandInterface ---

    public function getCronExpression(): string
    {
        // Rodar todo domingo à meia-noite
        return '0 0 * * 0';
    }

    public function getCronDescription(): string
    {
        return 'Limpeza semanal de notificações antigas para otimização de performance.';
    }

    public function getCronImportance(): string
    {
        return 'BAIXA'; // Importante para manutenção, mas não impede o funcionamento imediato
    }

    // ----------------------------------------------

    protected function configure(): void
    {
        $this
            ->addOption('days', 'd', InputOption::VALUE_REQUIRED, 'Remover notificações com mais de X dias', 30)
            ->setHelp(<<<HELP
Este comando remove notificações antigas para evitar o inchaço do banco de dados.

Exemplos de uso:
  <info>php bin/console app:notifications:cleanup</info> (Padrão: 30 dias)
  <info>php bin/console app:notifications:cleanup --days=15</info> (Limpeza mais agressiva)

Dica para Produção:
Agende no crontab do servidor para rodar semanalmente.
HELP
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $days = (int) $input->getOption('days');
        
        $io->title('Limpeza de Notificações');
        $io->note(sprintf('Alvo: Notificações criadas há mais de %d dias.', $days));

        try {
            $deletedCount = $this->notificationRepository->deleteOldNotifications($days);
            $io->success(sprintf('Limpeza concluída! %d registros removidos com sucesso.', $deletedCount));
        } catch (\Exception $e) {
            $io->error('Erro ao executar limpeza: ' . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}