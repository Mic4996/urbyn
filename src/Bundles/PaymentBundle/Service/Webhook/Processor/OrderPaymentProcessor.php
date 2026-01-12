<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Processor;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\OrderChangeLog;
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
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function process(PaymentStatusChangedEvent $event): void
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
        /** @var AbstractOrder|null $order */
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
    }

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