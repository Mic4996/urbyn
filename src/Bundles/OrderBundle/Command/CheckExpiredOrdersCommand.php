<?php

namespace App\Bundles\OrderBundle\Command;

use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Command\Cron\CronCommandInterface;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\ActionSource;
use App\Enum\OrderStatus;
use App\Repository\AbstractOrderRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * COMANDO DE MANUTENÇÃO DE PEDIDOS EXPIRADOS
 */
#[AsCommand(
    name: 'urbyn:orders:check-expired',
    description: 'Cancela automaticamente pedidos não confirmados que atingiram o horário agendado/estimado.',
)]
#[AutoconfigureTag('app.cron_command')]
class CheckExpiredOrdersCommand extends Command implements CronCommandInterface
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly AbstractOrderService $orderService,
        #[Target('monolog.logger.cron')]
        private readonly LoggerInterface $cronLogger
    ) {
        parent::__construct();
    }

    public function getCronExpression(): string
    {
        return '* * * * *'; // Todo minuto
    }

    public function getCronDescription(): string
    {
        return 'Cancela pedidos não confirmados (Timeout de Agendamento)';
    }

    public function getCronImportance(): string
    {
        return 'CRÍTICA';
    }

    protected function configure(): void
    {
        $this->setHelp(
            <<<HELP
Este comando varre a tabela de pedidos em busca de solicitações que não foram confirmadas 
pelo estabelecimento dentro do prazo (scheduledAt).

Regras:
- Pedidos Imediatos: Cancelados se o tempo estimado de entrega já passou.
- Pedidos Agendados: Cancelados se o início da janela de entrega/retirada já passou.

Uso:
  <info>php bin/console urbyn:orders:check-expired</info>

Dica: Deve ser agendado no crontab para rodar a cada minuto (* * * * *).
HELP
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $expiredOrders = $this->orderRepository->findExpiredOrdersForMaintenance();

        if (empty($expiredOrders)) {
            return Command::SUCCESS;
        }

        $this->cronLogger->info(sprintf('Iniciando limpeza de %d pedidos expirados.', count($expiredOrders)));

        foreach ($expiredOrders as $order) {
            try {
                $reason = $this->resolveCancellationReason($order);

                // Executamos o cancelamento
                $this->orderService->cancel($order, $reason, ActionSource::SYSTEM);

                // Log de sucesso no canal CRON
                $this->cronLogger->notice(sprintf(
                    '[Cron] Pedido #%d cancelado com sucesso. Status anterior: %s. Motivo: %s',
                    $order->getId(),
                    $order->getStatus()->value,
                    $reason
                ));

            } catch (\LogicException $e) {
                // Erro de regra de negócio (ex: transição inválida)
                $this->cronLogger->warning(sprintf('[Cron] Pulei pedido #%d: %s', $order->getId(), $e->getMessage()));
            } catch (\Exception $e) {
                // Erro grave (Banco fora, erro de código)
                $this->cronLogger->error(sprintf('[Cron] FALHA CRÍTICA no pedido #%d: %s', $order->getId(), $e->getMessage()));
            }
        }

        return Command::SUCCESS;
    }

    private function resolveCancellationReason(AbstractOrder $order): string
    {
        if ($order->getStatus() === OrderStatus::AWAITING_PAYMENT) {
            return 'Prazo para pagamento expirado.';
        }

        return ($order->getScheduleType() === ScheduleType::IMMEDIATE)
            ? 'Tempo limite de espera esgotado (Pedido Imediato).'
            : 'O estabelecimento não confirmou o agendamento a tempo.';
    }
}
