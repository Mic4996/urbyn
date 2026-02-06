<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentApprovedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Checkout\Session;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class CheckoutSessionCompletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'checkout.session.completed';
    }

    public function handle(mixed $event): Response
    {
        /** @var Session $session */
        $session = $event->data->object;
        $localPaymentId = $session->client_reference_id ?? null;

        if (!$localPaymentId) {
            $this->logger->debug('[Stripe Webhook] Sucesso sem client_reference_id', ['session_id' => $session->id]);
            return new Response('Ignorado: ID local ausente.', Response::HTTP_OK);
        }

        /** @var \App\Bundles\PaymentBundle\Entity\Payment|null $payment */
        $payment = $this->paymentRepository->find($localPaymentId);

        if (!$payment) {
            $this->logger->debug('[Stripe Webhook] Pagamento local não encontrado', ['id' => $localPaymentId]);
            return new Response('Pagamento local não encontrado.', Response::HTTP_OK);
        }

        // Se já estiver pago, ignoramos para evitar duplicidade (Idempotência)
        if ($payment->getStatus() === PaymentStatus::PAID) {
            $this->logger->debug('[Stripe Webhook] Pagamento já processado anteriormente', [
                'payment_id' => $payment->getId(),
                'status' => $payment->getStatus()->value
            ]);
            return new Response('Pagamento já processado anteriormente.', Response::HTTP_OK);
        }

        try {
            $this->em->wrapInTransaction(function() use ($payment, $session) {
                $oldStatus = $payment->getStatus();
                $newStatus = PaymentStatus::PAID;

                // Novo status
                $payment->setStatus($newStatus);
                
                $this->eventDispatcher->dispatch(new PaymentApprovedEvent(
                    Gateway::STRIPE,
                    $session->id,
                    $payment->getContextType(),
                    $oldStatus,
                    $newStatus,
                    $payment->getId()
                ));
            });

            return new Response('Pagamento aprovado com sucesso.', Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('[Stripe Webhook] Falha ao processar aprovação atômica', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);
            return new Response('Erro interno no processamento.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}