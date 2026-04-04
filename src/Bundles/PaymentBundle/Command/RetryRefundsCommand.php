<?php

namespace App\Bundles\PaymentBundle\Command;

use App\Bundles\PaymentBundle\Repository\PaymentRefundRepository;
use App\Bundles\PaymentBundle\Message\ExecuteRefundMessage;
use App\Command\Cron\CronCommandInterface;
use App\Enum\ActionSource;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'urbyn:refunds:retry',
    description: 'Processa novamente reembolsos que falharam por falta de saldo ou erros temporários.'
)]
#[AutoconfigureTag('app.cron_command')]
class RetryRefundsCommand extends Command implements CronCommandInterface
{
    public function __construct(
        private readonly PaymentRefundRepository $refundRepository,
        private readonly MessageBusInterface $bus,
        #[Target('monolog.logger.cron')]
        private readonly LoggerInterface $cronLogger
    ) {
        parent::__construct();
    }

    // --- Implementação da CronCommandInterface ---

    public function getCronExpression(): string
    {
        // Como o intervalo de retry é de 6 horas, rodar a cada hora é o ideal
        return '0 * * * *';
    }

    public function getCronDescription(): string
    {
        return 'Processa tentativas de estorno agendadas (Retry de saldo insuficiente).';
    }

    public function getCronImportance(): string
    {
        return 'ALTA';
    }

    // ----------------------------------------------

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Busca reembolsos agendados para retry que já passaram da hora de tentar
        $pendingRetries = $this->refundRepository->findReadyForRetry();

        if (empty($pendingRetries)) {
            $io->success('Nenhum reembolso pendente de tentativa encontrado.');
            return Command::SUCCESS;
        }

        $io->note(sprintf('Encontrados %d reembolsos para reprocessamento.', count($pendingRetries)));

        foreach ($pendingRetries as $refund) {
            // Despachamos para a fila ExecuteRefundMessage novamente
            // O Handler já sabe tratar se deve ser Total ou Líquido
            $this->bus->dispatch(new ExecuteRefundMessage(
                $refund->getPayment()->getId(),
                ActionSource::SYSTEM, // Marcamos como SYSTEM pois é um retry automático
                'Tentativa automática de estorno (Retry Scheduled).',
                $refund->getAmount()
            ));

            $this->cronLogger->info(sprintf(
                '[Refund Retry] Estorno #%d (Pagamento #%d) reenviado para fila. Tentativa: %d',
                $refund->getId(),
                $refund->getPayment()->getId(),
                $refund->getAttempts()
            ));

            $io->writeln(sprintf(
                ' <info>[QUEUED]</info> Refund ID: %d (Tentativa #%d) enviado para fila.', 
                $refund->getId(), 
                $refund->getAttempts()
            ));
        }

        $io->success('Todos os retries foram encaminhados para o Messenger.');

        return Command::SUCCESS;
    }
}