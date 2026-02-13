<?php

namespace App\Command\Setup\Modules;

use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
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
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

#[AutoconfigureTag('setup.module')]
class CleanupPaymentsModule extends AbstractSetupModule
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserConsoleLogger $logger,
        private readonly PaymentRepository $paymentRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        
        AppProvider $appProvider, 
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string
    {
        return 'cleanup_payments';
    }

    public function getLabel(): string
    {
        return 'Limpeza de Pagamentos (Expirar Pendentes)';
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->title('🧹 Iniciando Limpeza de Pagamentos Expirados');

        // Define o limite (ex: 2 horas atrás)
        $limitDate = new \DateTimeImmutable('-2 hours');
        
        $pendingPayments = $this->paymentRepository->createQueryBuilder('p')
            ->where('p.status = :status')
            ->andWhere('p.createdAt <= :limit')
            ->setParameter('status', PaymentStatus::CREATED)
            ->setParameter('limit', $limitDate)
            ->getQuery()
            ->getResult();

        if (empty($pendingPayments)) {
            $io->success('Nenhum pagamento pendente para processar.');
            return;
        }

        $count = 0;
        foreach ($pendingPayments as $payment) {
            $oldStatus = $payment->getStatus();
            
            // Atualiza o status do pagamento no banco
            $payment->setStatus(PaymentStatus::EXPIRED);
            
            // Dispara o evento que o OrderPaymentProcessor já escuta para cancelar o pedido
            $this->eventDispatcher->dispatch(new PaymentStatusChangedEvent(
                $payment->getId(),
                $payment->getContextType(),
                $oldStatus,
                PaymentStatus::EXPIRED,
                $payment->getGateway()->getLabel() ?? 'system'
            ));

            $io->text(sprintf(' - Pagamento ID <info>%d</info> marcado como expirado.', $payment->getId()));
            $count++;
        }

        $this->em->flush();

        $io->success(sprintf('Processo concluído! %d pagamentos foram limpos.', $count));
        
        // Log de auditoria do sistema Urbyn
        $this->logger->log($userConsole, 'PAYMENT_CLEANUP_SUCCESS', "Limpeza realizada em $count pagamentos pendentes.");
    }
}