<?php

namespace App\Bundles\PaymentBundle\Service\Processor;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Event\AbstractPaymentEvent;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\OrderChangeLog;
use App\Enum\ActionSource;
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
        private readonly NotificationService $notificationService,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function process(AbstractOrder $order, AbstractPaymentEvent $event): void
    {
        $this->logger->debug("[OrderPaymentProcessor] Iniciando processamento para Pedido #{$order->getId()}", [
            'event_id' => $event->getPaymentId(),
            'new_status' => $event->getNewStatus()->value
        ]);

        $maxAttempts = $this->globalConfig->getMaxAttemptsPerOrder();

        // Conta quantos pagamentos já falharam ou expiraram anteriormente
        $failedPaymentsCount = $order->getPayments()->filter(fn(Payment $p) => 
            $p->getStatus()->isFailed() || $p->getStatus()->isExpired()
        )->count();

        // A tentativa atual é a contagem de falhas anteriores + 1
        $currentAttemptsCount = $failedPaymentsCount + 1;

        // Bloqueio de segurança: Se o pedido já está finalizado, não faz nada.
        if (in_array($order->getStatus(), [OrderStatus::PAID, OrderStatus::CANCELED])) {
            $this->logger->debug("[OrderPaymentProcessor] Pedido já finalizado, ignorando processamento.", [
                'order_id' => $order->getId(),
                'order_status' => $order->getStatus()->value
            ]);
            return;
        }

        try {
            // --- FLUXO DE SUCESSO (PAID) ---
            if ($event->getNewStatus()->isPaid()) {
                $this->handleSuccess($order, $event);
                return;
            }

            // --- FLUXO DE FALHA OU EXPIRAÇÃO ---
            if ($event->getNewStatus()->isFailed() || $event->getNewStatus()->isExpired()) {
                
                // REGRA: Só cancelamos o pedido se:
                // A) For a tentativa mais recente (idempotência)
                // B) Já atingiu o limite máximo de tentativas (ex: 3 de 3)
                $isMostRecent = $order->getPayment()?->getId() === $event->getPaymentId();
                $hasReachedLimit = $currentAttemptsCount >= $maxAttempts;

                if ($isMostRecent && $hasReachedLimit) {
                    $this->handleFailure($order, $event, "Limite de {$maxAttempts} tentativas atingido.");
                } elseif ($isMostRecent) {
                    // Se falhou mas ainda NÃO atingiu o limite, damos a nova chance
                    $this->notifyRetryOpportunity($order, $currentAttemptsCount, $maxAttempts);
                    
                    // Registrar no log do pedido que houve uma falha mas o pedido segue ativo
                    $order->addChangeLog(OrderChangeLog::forStatus(
                        $order, $order->getStatus(), $order->getStatus(), ActionSource::PAYMENT_GATEWAY, 
                        "Tentativa {$currentAttemptsCount} falhou. Pedido mantido para nova tentativa."
                    ));
                    $this->em->flush();
                } else {
                    $this->logger->debug("[OrderPaymentProcessor] Tentativa de pagamento que não é a mais recente, ignorando ação.", [
                        'order_id' => $order->getId(),
                        'payment_id' => $event->getPaymentId(),
                        'latest_payment_id' => $order->getPayment()?->getId()
                    ]);
                }

                return;
            }

        } catch (\Throwable $e) {

            $this->logger->error("[OrderPaymentProcessor] Erro CRÍTICO ao processar pedido #{$order->getId()}.", [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'order_id' => $order->getId(),
                'payment_id' => $event->getPaymentId(),
                'new_status' => $event->getNewStatus()->value
            ]);

            // Re-lançamos para que o wrapInTransaction do Handler dê rollback no pagamento também!
            throw $e;
        }
    }

    public function handleFailure(
        AbstractOrder $order, 
        AbstractPaymentEvent $event, 
        string $reasonNote,
        ?string $customNotificationMessage = null
    ): void {
        $previousStatus = $order->getStatus();
        $order->setStatus(OrderStatus::CANCELED);

        // O log interno continua técnico e detalhado
        $logNote = sprintf('Pedido cancelado: %s (%s via %s).', 
            $reasonNote, 
            $event->getNewStatus()->label(), 
            $event->getGateway()->getLabel()
        );

        $order->addChangeLog(OrderChangeLog::forStatus(
            $order, 
            $previousStatus, 
            OrderStatus::CANCELED, 
            ActionSource::PAYMENT_GATEWAY, 
            $logNote
        ));

        $this->em->flush();

        // Definimos a mensagem da notificação: Customizada ou Padrão
        $notificationBody = $customNotificationMessage ?? 
            "Infelizmente as tentativas de pagamento para o pedido #{$order->getId()} falharam e ele foi cancelado.";

        // Notificação de Cancelamento Definitivo
        $this->notificationService->notifyUser(
            $order->getUser()->getId(),
            'Pedido Cancelado ❌',
            $notificationBody,
            Notification::TYPE_ERROR,
            $this->generateClientLink($order)
        );

        $this->eventDispatcher->dispatch(new OrderCanceledEvent(
            $order, 
            $previousStatus, 
            $logNote, 
            ActionSource::PAYMENT_GATEWAY
        ));
    }

    private function handleSuccess(AbstractOrder $order, AbstractPaymentEvent $event): void
    {
        $previousStatus = $order->getStatus();
        $order->setStatus(OrderStatus::PAID);

        $order->addChangeLog(OrderChangeLog::forStatus(
            $order, $previousStatus, OrderStatus::PAID, ActionSource::PAYMENT_GATEWAY, "Pagamento aprovado via " . $event->getGateway()->getLabel()
        ));

        $this->em->flush();
        $this->notifySuccess($order, $event->getGateway()->value);
    }

    private function notifySuccess(AbstractOrder $order, string $gatewayName): void
    {
        // Vendedor
        $this->notificationService->notifyWorkspace(
            $order->getSeller()->getId(),
            'Novo Pagamento Confirmado! 💸',
            sprintf('O pedido #%d (%s) foi pago via %s. Inicie a preparação.',
                $order->getId(), NumberHelper::formatToBRL($order->getTotalCents() / 100), ucfirst($gatewayName)),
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

        $this->logger->debug("[OrderPaymentProcessor] Notificação de re-tentativa enviada para o pedido #{$order->getId()} ({$currentCount}/{$maxAttempts})");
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