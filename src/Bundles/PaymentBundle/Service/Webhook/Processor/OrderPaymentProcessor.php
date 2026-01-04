<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Processor;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\OrderChangeLog;
use App\Enum\OrderStatus;
use App\Helper\NumberHelper;
use App\Repository\AbstractOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class OrderPaymentProcessor
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly NotificationService $notificationService,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function process(PaymentStatusChangedEvent $event): void
    {
        /** @var AbstractOrder|null $order */
        $order = $this->orderRepository->findOneBy(['payment' => $event->paymentId]);

        if (!$order) {
            $this->logger->error("[OrderPaymentProcessor] Pedido não encontrado para o pagamento", [
                'payment_id' => $event->paymentId
            ]);
            return;
        }

        // --- Evitar processamento duplicado (Idempotência) ---
        if ($order->getStatus() === OrderStatus::PAID) {
            return; 
        }

        try {
            $previousStatus = $order->getStatus();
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

            // --- NOTIFICAR VENDEDOR (Foco na Ação) ---
            $workspace = $order->getSeller();
            $this->notificationService->notifyWorkspace(
                $workspace->getId(),
                'Novo Pagamento Confirmado! 💸',
                sprintf(
                    'O pedido #%d (%s) foi pago via %s. Você já pode iniciar a preparação.',
                    $order->getId(),
                    NumberHelper::formatToBRL($order->getTotal()),
                    ucfirst($event->gatewayName)
                ),
                Notification::TYPE_SUCCESS,
                //$this->urlGenerator->generate('manager.orders.details', ['id' => $order->getId()]) // Link da Gestão
            );

            // --- NOTIFICAR CLIENTE (Foco na Tranquilidade) ---
            $user = $order->getUser();
            $this->notificationService->notifyUser(
                $user->getId(),
                'Seu pagamento foi aprovado! 🎉',
                sprintf(
                    'Tudo certo! O pagamento do pedido #%d foi confirmado e o vendedor já foi notificado.',
                    $order->getId()
                ),
                Notification::TYPE_SUCCESS,
                $this->generateClientLink($order->getId())
            );
            
            $this->em->flush();
            $this->logger->info("[OrderPaymentProcessor] Pedido #{$order->getId()} processado com sucesso.");
            
        } catch (\Throwable $e) {
            $this->logger->error("[OrderPaymentProcessor] Erro ao processar transição", [
                'order_id' => $order->getId(),
                'error' => $e->getMessage()
            ]);
        }
    }

    private function generateClientLink(int $orderId): string
    {
        return $this->urlGenerator->generate('user.purchases.details', ['id' => $orderId]);
    }
}