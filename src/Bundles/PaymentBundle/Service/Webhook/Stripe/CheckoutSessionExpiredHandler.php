<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentExpiredEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class CheckoutSessionExpiredHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'checkout.session.expired';
    }

    public function handle(mixed $event): Response
    {
        $session = $event->data->object;
        $localPaymentId = $session->client_reference_id ?? null;

        if (!$localPaymentId) {
            $this->logger->debug('Webhook Stripe: checkout.session.expired sem client_reference_id.', [
                'session_id' => $session->id
            ]);
            return new Response('Ignorado: ID local ausente.', Response::HTTP_OK);
        }

        /** @var \App\Bundles\PaymentBundle\Entity\Payment|null $payment */
        $payment = $this->paymentRepository->find($localPaymentId);

        if (!$payment) {
            $this->logger->debug('Webhook Stripe: checkout.session.expired para pagamento inexistente.', [
                'session_id' => $session->id,
                'local_payment_id' => $localPaymentId
            ]);
            return new Response('Ignorado: Pagamento não encontrado.', Response::HTTP_OK);
        }

        // Se já for final (Pago, Cancelado, etc), não expiramos
        if ($payment->getStatus()->isFinal()) {
            $this->logger->debug('Webhook Stripe: checkout.session.expired para pagamento já em status final.', [
                'session_id' => $session->id,
                'local_payment_id' => $localPaymentId,
                'current_status' => $payment->getStatus()->value
            ]);
            return new Response('Ignorado: Pagamento já possui status final.', Response::HTTP_OK);
        }

        try {
            $this->em->wrapInTransaction(function() use ($payment, $session) {
                $oldStatus = $payment->getStatus();
                $newStatus = PaymentStatus::EXPIRED;

                // Atualiza o status localmente
                $payment->setStatus($newStatus);
                
                $this->eventDispatcher->dispatch(new PaymentExpiredEvent(
                    Gateway::STRIPE,
                    $session->id,               // ID da Sessão que expirou
                    $payment->getContextType(),
                    $oldStatus,
                    $newStatus,
                    $payment->getId()
                ));
            });

            return new Response('Expiração processada com sucesso.', Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('[Stripe Webhook] Erro ao processar expiração.', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);
            return new Response('Erro interno.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}