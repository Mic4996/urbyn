<?php

namespace App\Bundles\PaymentBundle\Command;

use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Service\PaymentSyncService;
use App\Command\Cron\CronCommandInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Target;

#[AsCommand(
    name: 'urbyn:payments:watch',
    description: 'Sincroniza pagamentos pendentes que não foram atualizados via Webhook.'
)]
#[AutoconfigureTag('app.cron_command')]
class WatchPendingPaymentsCommand extends Command implements CronCommandInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly PaymentSyncService $syncService,
        #[Target('monolog.logger.cron')]
        private readonly LoggerInterface $cronLogger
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
        $stalePayments = $this->paymentRepository->findStalePendingPayments(10);

        if (empty($stalePayments)) {
            return Command::SUCCESS;
        }

        $this->cronLogger->info(sprintf(
            '[Payments Watch] Iniciando sincronização ativa de %d pagamentos estagnados.', 
            count($stalePayments)
        ));

        foreach ($stalePayments as $payment) {
            try {
                $this->syncService->sync($payment);
                
                $this->cronLogger->debug(sprintf(
                    '[Payments Watch] Mensagem de sync enviada para Fila: ID %d (Gateway: %s)',
                    $payment->getId(),
                    $payment->getGateway()->value
                ));
            } catch (\Exception $e) {
                $this->cronLogger->error(sprintf(
                    '[Payments Watch] Erro ao despachar sync para pagamento #%d: %s',
                    $payment->getId(),
                    $e->getMessage()
                ));
            }
        }

        return Command::SUCCESS;
    }
}