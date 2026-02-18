<?php

namespace App\Bundles\PaymentBundle\EventSubscriber;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\PaymentBundle\Event\PaymentApprovedEvent;
use App\Bundles\PaymentBundle\Event\PaymentCanceledEvent;
use App\Bundles\PaymentBundle\Event\PaymentExpiredEvent;
use App\Bundles\PaymentBundle\Event\PaymentFailedEvent;
use App\Bundles\PaymentBundle\Event\PaymentRefundedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Helper\NumberHelper;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class PaymentNotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly PaymentRepository $paymentRepository,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            //PaymentApprovedEvent::class => 'onPaymentApproved',
            //PaymentCanceledEvent::class => 'onPaymentCanceled',
            //PaymentExpiredEvent::class => 'onPaymentExpired',
            //PaymentFailedEvent::class => 'onPaymentFailed',
            PaymentRefundedEvent::class => 'onPaymentRefunded',
        ];
    }

/*     public function onPaymentApproved(PaymentApprovedEvent $event): void
    {
        $this->sendNotification(
            $event->getPaymentId(),
            'Pagamento Confirmado! 🎉',
            'Recebemos o valor de %s %s referente a "%s". Obrigado!',
            Notification::TYPE_SUCCESS
        );
    } */

/*     public function onPaymentCanceled(PaymentCanceledEvent $event): void
    {
        $this->sendNotification(
            $event->getPaymentId(),
            'Pagamento Cancelado 🚫',
            'O pagamento de %s %s para "%s" foi cancelado.',
            Notification::TYPE_INFO
        );
    } */

/*     public function onPaymentExpired(PaymentExpiredEvent $event): void
    {
        $this->sendNotification(
            $event->getPaymentId(),
            'Pagamento Expirado ⏳',
            'O prazo para pagamento de "%s" expirou. Se ainda tiver interesse, você precisará gerar um novo pagamento.',
            Notification::TYPE_WARNING
        );
    } */

  /*   public function onPaymentFailed(PaymentFailedEvent $event): void
    {
        $this->sendNotification(
            $event->getPaymentId(),
            'Falha no Pagamento ❌',
            'Não conseguimos processar o pagamento de %s %s para "%s". Verifique os dados e tente novamente.',
            Notification::TYPE_ERROR
        );
    } */

    public function onPaymentRefunded(PaymentRefundedEvent $event): void
    {
        $this->sendNotification(
            $event->getPaymentId(),
            'Reembolso concluído 💸',
            'O reembolso de %s %s referente a "%s" foi processado. Você pode conferir os prazos e detalhes em nossos Termos de Serviço.',
            Notification::TYPE_INFO
        );
    }

    /**
     * Centraliza a lógica de envio para evitar repetição
     */
    private function sendNotification(int $paymentId, string $title, string $messageTemplate, string $type): void
    {
        $payment = $this->paymentRepository->find($paymentId);
        
        if (!$payment || !$payment->getUser()) {
            return;
        }

        $currency = strtoupper($payment->getCurrency());
        $value = NumberHelper::formatToBRL($payment->getAmount() / 100);
        $description = $payment->getDescription() ?? "Pagamento #" . $payment->getId();

        // Tratamos templates com 2 ou 3 variáveis (Expirado não usa valor na frase de exemplo)
        $message = (str_contains($messageTemplate, '%s %s %s')) 
            ? sprintf($messageTemplate, $currency, $value, $description)
            : sprintf($messageTemplate, $currency, $value, $description); 
            
        // Ajuste fino para o template de expiração que só tem um %s no exemplo acima
        if (substr_count($messageTemplate, '%s') === 1) {
            $message = sprintf($messageTemplate, $description);
        } elseif (substr_count($messageTemplate, '%s') === 3) {
            $message = sprintf($messageTemplate, $currency, $value, $description);
        }

        $this->notificationService->notifyUser(
            $payment->getUser()->getId(),
            $title,
            $message,
            $type,
            $this->getPurchasesLink()
        );
    }

    private function getPurchasesLink(): string
    {
        return $this->urlGenerator->generate('user.purchases.index', [], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}