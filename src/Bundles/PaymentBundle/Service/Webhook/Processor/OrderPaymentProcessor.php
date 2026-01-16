<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Processor;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\OrderChangeLog;
use App\Enum\OrderActionSource;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Helper\NumberHelper;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class OrderPaymentProcessor
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly NotificationService $notificationService,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function process(PaymentStatusChangedEvent $event): void
    {
        $payment = $this->paymentRepository->find($event->paymentId);
        if (!$payment || !$payment->getOrder()) {
            return;
        }

        $order = $payment->getOrder();
        $maxAttempts = $this->globalConfig->getMaxAttemptsPerOrder();
        $currentAttemptsCount = $order->getPayments()->count();

        // Bloqueio de segurança: Se o pedido já está finalizado, não faz nada.
        if (in_array($order->getStatus(), [OrderStatus::PAID, OrderStatus::CANCELED])) {
            return;
        }

        try {
            // --- FLUXO DE SUCESSO (PAID) ---
            if ($event->newStatus->isPaid()) {
                $this->handleSuccess($order, $event);
                return;
            }

            // --- FLUXO DE FALHA OU EXPIRAÇÃO ---
            if ($event->newStatus->isFailed() || $event->newStatus->isExpired()) {
                
                // REGRA: Só cancelamos o pedido se:
                // A) For a tentativa mais recente (idempotência)
                // B) Já atingiu o limite máximo de tentativas (ex: 3 de 3)
                $isMostRecent = $order->getPayment()?->getId() === $payment->getId();
                $hasReachedLimit = $currentAttemptsCount >= $maxAttempts;

                if ($isMostRecent && $hasReachedLimit) {
                    $this->handleFailure($order, $event, "Limite de {$maxAttempts} tentativas atingido.");
                } elseif ($isMostRecent) {
                    // Se falhou mas ainda NÃO atingiu o limite, damos a nova chance
                    $this->notifyRetryOpportunity($order, $currentAttemptsCount, $maxAttempts);
                    
                    // Registrar no log do pedido que houve uma falha mas o pedido segue ativo
                    $order->addChangeLog(OrderChangeLog::forStatus(
                        $order, $order->getStatus(), $order->getStatus(), OrderActionSource::PAYMENT_GATEWAY, 
                        "Tentativa {$currentAttemptsCount} falhou. Pedido mantido para nova tentativa."
                    ));
                    $this->em->flush();
                }
            }

        } catch (\Throwable $e) {
            $this->logger->error("[OrderPaymentProcessor] Erro técnico", ['error' => $e->getMessage()]);
        }
    }

    private function handleFailure(AbstractOrder $order, PaymentStatusChangedEvent $event, string $reasonNote): void
    {
        $previousStatus = $order->getStatus();
        $order->setStatus(OrderStatus::CANCELED);

        $logNote = sprintf('Pedido cancelado: %s (%s via %s).', 
            $reasonNote, 
            $event->newStatus->value, 
            ucfirst($event->gatewayName)
        );

        $order->addChangeLog(OrderChangeLog::forStatus(
            $order, $previousStatus, OrderStatus::CANCELED, OrderActionSource::PAYMENT_GATEWAY, $logNote
        ));

        $this->em->flush();

        // Notificação de Cancelamento Definitivo
        $this->notificationService->notifyUser(
            $order->getUser()->getId(),
            'Pedido Cancelado ❌',
            "Infelizmente as tentativas de pagamento para o pedido #{$order->getId()} falharam e ele foi cancelado.",
            Notification::TYPE_ERROR,
            $this->generateClientLink($order)
        );

        $this->eventDispatcher->dispatch(new OrderCanceledEvent($order, $previousStatus, $logNote, OrderActionSource::PAYMENT_GATEWAY));
    }

    private function handleSuccess(AbstractOrder $order, PaymentStatusChangedEvent $event): void
    {
        $previousStatus = $order->getStatus();
        $order->setStatus(OrderStatus::PAID);

        $order->addChangeLog(OrderChangeLog::forStatus(
            $order, $previousStatus, OrderStatus::PAID, OrderActionSource::PAYMENT_GATEWAY, "Pagamento aprovado via " . ucfirst($event->gatewayName)
        ));

        $this->em->flush();
        $this->notifySuccess($order, $event->gatewayName);
    }

/*     public function process(PaymentStatusChangedEvent $event): void
    {
        // Obter Pagamento
        $payment = $this->paymentRepository->findOneBy(['id' => $event->paymentId]);

        if (!$payment) {
            $this->logger->error("[OrderPaymentProcessor] Pagamento não encontrado", [
                'payment_id' => $event->paymentId
            ]);
            return;
        }

        // Obter Pedido
        // @var AbstractOrder|null $order
        $order = $payment->getOrder();

        if (!$order) {
            $this->logger->error("[OrderPaymentProcessor] Pedido não encontrado para o pagamento", [
                'payment_id' => $event->paymentId
            ]);
            return;
        }

        // --- Evitar re-processamento se o pedido já estiver em um estado final ---
        if (in_array($order->getStatus(), [OrderStatus::CANCELED, OrderStatus::PAID])) {
            return; 
        }

        try {

            $previousStatus = $order->getStatus();

            // --- FLUXO DE CANCELAMENTO (EXPIRED / FAILED) ---
            if ($event->newStatus === PaymentStatus::EXPIRED || $event->newStatus === PaymentStatus::FAILED) {
                $order->setStatus(OrderStatus::CANCELED);

                $logNote = sprintf(
                    'Pagamento %s via %s. O status mudou de %s para %s.',
                    $event->newStatus === PaymentStatus::EXPIRED ? 'expirado' : 'falhou',
                    ucfirst($event->gatewayName),
                    $previousStatus->label(),
                    OrderStatus::CANCELED->label()
                );

                $order->addChangeLog(OrderChangeLog::forStatus(
                    $order, $previousStatus, OrderStatus::CANCELED, 'System/PaymentGateway', $logNote
                ));

                $this->em->persist($order);
                $this->em->flush();

                // Notificar Usuário sobre a Falha (Oportunidade de nova tentativa)
                $this->notificationService->notifyUser(
                    $order->getUser()->getId(),
                    'Ops! Houve um problema com seu pagamento 😕',
                    sprintf('O pagamento do pedido #%d não foi concluído (%s). Seu pedido foi cancelado.', 
                        $order->getId(), 
                        $event->newStatus === PaymentStatus::EXPIRED ? 'tempo esgotado' : 'cartão recusado'),
                    Notification::TYPE_ERROR,
                    $this->generateClientLink($order)
                );

                $this->eventDispatcher->dispatch(new OrderCanceledEvent(
                    $order, $previousStatus, "Pedido cancelado por falta de pagamento."
                ));

                $this->logger->info("[OrderPaymentProcessor] Pedido #{$order->getId()} cancelado. Motivo: {$event->newStatus->value}");
                return;
            }

            // --- FLUXO DE SUCESSO (PAID) ---
            $order->setStatus(OrderStatus::PAID);

            // Registro de Log mais detalhado
            $logNote = sprintf(
                'Pagamento confirmado via %s. O status mudou de %s para %s.',
                ucfirst($event->gatewayName),
                $previousStatus->label(),
                OrderStatus::PAID->label()
            );

            $log = OrderChangeLog::forStatus(
                $order,
                $previousStatus,
                OrderStatus::PAID,
                'System/PaymentGateway',
                $logNote
            );
            $order->addChangeLog($log);

            // Notificações de Sucesso (Vendedor e Cliente)
            $this->notifySuccess($order, $event->gatewayName);
            $this->em->persist($order);    
            $this->em->flush();
            $this->logger->info("[OrderPaymentProcessor] Pedido #{$order->getId()} processado com sucesso.");
            
        } catch (\Throwable $e) {
            $this->logger->error("[OrderPaymentProcessor] Erro ao processar transição", [
                'order_id' => $order->getId(),
                'error' => $e->getMessage()
            ]);
        }
    } */

    private function notifySuccess(AbstractOrder $order, string $gatewayName): void
    {
        // Vendedor
        $this->notificationService->notifyWorkspace(
            $order->getSeller()->getId(),
            'Novo Pagamento Confirmado! 💸',
            sprintf('O pedido #%d (%s) foi pago via %s. Inicie a preparação.',
                $order->getId(), NumberHelper::formatToBRL($order->getTotal()), ucfirst($gatewayName)),
            Notification::TYPE_SUCCESS,
            $this->generateManagerLink($order)
        );

        // Cliente
        $this->notificationService->notifyUser(
            $order->getUser()->getId(),
            'Seu pagamento foi aprovado! 🎉',
            sprintf('Tudo certo! O pagamento do pedido #%d foi confirmado.', $order->getId()),
            Notification::TYPE_SUCCESS,
            $this->generateClientLink($order)
        );
    }

    private function notifyRetryOpportunity(AbstractOrder $order, int $currentCount, int $maxAttempts): void
    {
        $remaining = $maxAttempts - $currentCount;
        
        // Se ainda restam tentativas, incentivamos o uso de outro método
        $message = sprintf(
            'Ocorreu um problema com o pagamento do pedido #%d. Você ainda possui %d %s para tentar novamente antes do cancelamento.',
            $order->getId(),
            $remaining,
            $remaining === 1 ? 'tentativa' : 'tentativas'
        );

        $this->notificationService->notifyUser(
            $order->getUser()->getId(),
            'Problema com o Pagamento 💳',
            $message,
            Notification::TYPE_WARNING,
            $this->generateClientLink($order)
        );

        $this->logger->info("[OrderPaymentProcessor] Notificação de re-tentativa enviada para o pedido #{$order->getId()} ({$currentCount}/{$maxAttempts})");
    }

    private function generateClientLink(AbstractOrder $order): ?string
    {
        try {
        return $this->urlGenerator->generate(
            $order->getClientDetailRoute(), 
            ['id' => $order->getId()]);
        } catch (\Throwable $e) {
            $this->logger->error("[OrderPaymentProcessor] Rota de detalhes não encontrada para o plugin");
            return null;
        }
    }

    private function generateManagerLink(AbstractOrder $order): ?string
    {
        try {
            return $this->urlGenerator->generate(
                $order->getManagerDetailRoute(), 
                ['id' => $order->getId()]
            );
        } catch (\Throwable $e) {
            $this->logger->error("[OrderPaymentProcessor] Rota de gerência não encontrada para o plugin");
            return null;
        }
    }
    
}