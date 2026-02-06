<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentCanceledEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class PaymentIntentCanceledHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_intent.canceled';
    }

    public function handle(mixed $event): Response
    {
        $intent = $event->data->object;
        $localPaymentId = $intent->metadata->local_payment_id ?? null;

        if (!$localPaymentId) {
            // Log debug caso o ID do pagamento local não esteja presente
            $this->logger->debug('Webhook Stripe: payment_intent.canceled recebido sem local_payment_id.', [
                'intent_id' => $intent->id
            ]);
            return new Response('Ignorado: local_payment_id não encontrado.', Response::HTTP_OK);
        }

        /** @var \App\Bundles\PaymentBundle\Entity\Payment|null $payment */
        $payment = $this->paymentRepository->find($localPaymentId);
        if (!$payment) {
            // Log debug caso o pagamento não seja encontrado
            $this->logger->debug('Webhook Stripe: payment_intent.canceled recebido para um pagamento inexistente.', [
                'intent_id' => $intent->id,
                'local_payment_id' => $localPaymentId
            ]);
            return new Response('Ignorado: pagamento não encontrado.', Response::HTTP_OK);
        }

        if ($payment->getStatus()->isFinal()) {
            // Log debug caso o pagamento já esteja em status final
            $this->logger->debug('Webhook Stripe: payment_intent.canceled recebido para um pagamento já em status final.', [
                'intent_id' => $intent->id,
                'local_payment_id' => $localPaymentId,
                'current_status' => $payment->getStatus()->value
            ]);
            return new Response('Ignorado: pagamento já em status final.', Response::HTTP_OK);
        }

        try {
            $this->em->wrapInTransaction(function() use ($payment, $intent) {
                $oldStatus = $payment->getStatus();
                $newStatus = PaymentStatus::CANCELED;

                // Atualiza o status localmente
                $payment->setStatus($newStatus);
                
                $this->eventDispatcher->dispatch(new PaymentCanceledEvent(
                    Gateway::STRIPE,
                    $intent->id,
                    $payment->getContextType(),
                    $oldStatus,
                    $newStatus,
                    $payment->getId()
                ));
            });

            return new Response('Cancelamento processado com sucesso.', Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('[Stripe Webhook] Falha na transação de cancelamento.', [
                'payment_id' => $payment->getId(),
                'intent_id' => $intent->id,
                'error' => $e->getMessage()
            ]);
            return new Response('Erro interno no processamento.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new Response('Cancelamento processado.', Response::HTTP_OK);
    }
}