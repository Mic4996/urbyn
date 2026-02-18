<?php

namespace App\Bundles\PaymentBundle\Command;

use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Service\PaymentSyncService;
use App\Command\Cron\CronCommandInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AsCommand(
    name: 'urbyn:payments:watch',
    description: 'Sincroniza pagamentos pendentes que não foram atualizados via Webhook.'
)]
#[AutoconfigureTag('app.cron_command')]
class WatchPendingPaymentsCommand extends Command implements CronCommandInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly PaymentSyncService $syncService
    ) {
        parent::__construct();
    }

    // --- Implementação da CronCommandInterface ---

    public function getCronExpression(): string
    {
        // Rodar a cada 5 minutos garante agilidade na recuperação de status
        return '*/5 * * * *';
    }

    public function getCronDescription(): string
    {
        return 'Monitora e sincroniza pagamentos pendentes para cobrir falhas de Webhook.';
    }

    public function getCronImportance(): string
    {
        return 'CRÍTICA'; // Essencial para não perder vendas pagas
    }

    // ----------------------------------------------

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // Buscamos pagamentos PENDING com mais de 10 minutos de vida
        $stalePayments = $this->paymentRepository->findStalePendingPayments(10);

        if (empty($stalePayments)) {
            $io->success('Nenhum pagamento pendente estagnado encontrado.');
            return Command::SUCCESS;
        }

        $io->note(sprintf('Encontrados %d pagamentos para sincronização ativa.', count($stalePayments)));

        foreach ($stalePayments as $payment) {
            $this->syncService->sync($payment);
            $io->writeln(sprintf(' <info>[OK]</info> Sincronização disparada para o Pagamento ID: %d', $payment->getId()));
        }

        $io->success('Processo de monitoramento concluído.');

        return Command::SUCCESS;
    }
}