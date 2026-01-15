<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Enum\PaymentMethodType;
use App\Bundles\PaymentBundle\Message\CollectStripeFeesMessage;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Dom\Entity;
use Psr\Log\LoggerInterface;
use Stripe\PaymentIntent;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

#[AutoconfigureTag('webhooks.handler')]
class PaymentIntentSucceededHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_intent.succeeded';
    }

    public function handle(mixed $event): Response
    {
        /** @var PaymentIntent $paymentIntent */
        $paymentIntent = $event->data->object;

        try {

            // Verificar se e necessario a coleta de taxas
            $localPaymentId = $paymentIntent->metadata->local_payment_id ?? null;

            if (!$localPaymentId) {
                $this->logger->warning("[Stripe] Webhook PI sem local_payment_id nos metadados. Ignorando coleta de taxas.", ['pi' => $paymentIntent->id]);
                return new Response('Ignorado: local_payment_id não encontrado.', Response::HTTP_OK);
            }

            /** @var Payment|null $payment */
            $payment = $this->paymentRepository->find($localPaymentId);

            if (!$payment) {
                $this->logger->error("[Stripe] Pagamento local não encontrado para o PI. Ignorando coleta de taxas.", ['id' => $localPaymentId, 'pi' => $paymentIntent->id]);
                return new Response('Ignorado: Pagamento local não encontrado.', Response::HTTP_OK);
            }

            $method = PaymentMethodType::tryFrom($paymentIntent->payment_method_types[0]);
            if ($method){
                $payment->setMethodType($method);
                $this->em->flush();
            }
            
            if (!$payment->requiresFeeCollection()) {
                $this->logger->info("[Stripe] Pagamento não requer coleta de taxas. Ignorando.", ['payment_id' => $localPaymentId]);
                return new Response('Ignorado: Coleta de taxas não necessária.', Response::HTTP_OK);
            }

            if ($payment->getFeeCollectionStatus() === PaymentFeeCollectionStatus::COLLECTED || $payment->getFeeCollectionStatus() === PaymentFeeCollectionStatus::NOT_APPLICABLE) {
                $this->logger->info("[Stripe] Taxas já coletadas ou não aplicaveis. Ignorando.", ['payment_id' => $localPaymentId]);
                return new Response('Ignorado: Taxas já coletadas.', Response::HTTP_OK);
            }

            $this->logger->info('[Stripe Webhook] Despachando coleta de taxas para fila assíncrona.', [
                'payment_intent_id' => $paymentIntent->id
            ]);

            // Despachamos a mensagem com um delay de 10 segundos (10000ms)
            // Isso dá tempo de sobra para o Stripe consolidar os dados internos.
            $this->bus->dispatch(
                new CollectStripeFeesMessage($paymentIntent->id),
                [new DelayStamp(10000)]
            );

            return new Response('Coleta de taxas agendada.', Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('[Stripe Webhook] Falha ao agendar coleta de taxas', [
                'payment_intent_id' => $paymentIntent->id,
                'error' => $e->getMessage()
            ]);
            
            return new Response('Erro ao agendar processo.', Response::HTTP_OK);
        }
    }
}