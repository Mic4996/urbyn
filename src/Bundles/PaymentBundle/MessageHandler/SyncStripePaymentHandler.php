<?php

namespace App\Bundles\PaymentBundle\MessageHandler;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Message\SyncStripePaymentMessage;
use App\Bundles\PaymentBundle\Message\ProcessApprovedPaymentMessage;
use App\Bundles\PaymentBundle\Message\ProcessCanceledPaymentMessage;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Message\ProcessExpiredPaymentMessage;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Util\StripeIdHelper;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Psr\Log\LoggerInterface;

#[AsMessageHandler]
final class SyncStripePaymentHandler
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(SyncStripePaymentMessage $message): void
    {
        $paymentId = $message->getPaymentIntentId();
        if (!$paymentId){
            // Log de erro para ID de Intent ausente
            $this->logger->error('[Stripe Sync Worker] Falha ao sincronizar: PaymentIntent ID ausente.', [
                'payment_id' => $paymentId
            ]);
            return;
        }

        try {
            
            // Criamos o cliente
            $stripeClient = $this->stripeClientFactory->create();

            // Normalizamos a descoberta dos dados (ID Local + Status do Stripe)
            $syncData = match (true) {
                // Session (cs_...)
                StripeIdHelper::isSession($paymentId) => (function() use ($stripeClient, $paymentId) {
                    $session = $stripeClient->checkout->sessions->retrieve($paymentId, ['expand' => ['payment_intent']]);
                    
                    $localId = $session->client_reference_id;
                    $status = $session->status; // 'open', 'complete', ou 'expired'

                    if ($session->payment_intent) {
                        $intent = $session->payment_intent instanceof \Stripe\PaymentIntent 
                            ? $session->payment_intent 
                            : $stripeClient->paymentIntents->retrieve($session->payment_intent);
                        
                        return [
                            'localId' => $intent->metadata->local_payment_id ?? $localId,
                            'status' => $intent->status // Succeeded, Canceled, etc.
                        ];
                    }
                    
                    // Fallback para sessões sem Intent (Expiradas)
                    return [
                        'localId' => $localId,
                        'status' => ($status === 'expired') ? 'expired' : 'requires_payment_method'
                    ];
                })(),

                // Caso Intent Direto (pi_...)
                StripeIdHelper::isIntent($paymentId) => (function() use ($stripeClient, $paymentId) {
                    $intent = $stripeClient->paymentIntents->retrieve($paymentId);
                    return [
                        'localId' => $intent->metadata->local_payment_id ?? null,
                        'status' => $intent->status
                    ];
                })(),

                default => null
            };

            if (!$syncData || !$syncData['localId']) {
                $this->logger->error('[Stripe Sync Worker] Falha ao recuperar ID local ou dados do Stripe.', [
                    'stripe_id' => $paymentId
                ]);
                return;
            }

            /** @var Payment|null $payment */
            $payment = $this->paymentRepository->find($syncData['localId']);

            if (!$payment || $payment->getStatus()->isFinal()) {
                return;
            }

            $stripeStatus = 'canceled'; // $syncData['status'];

            $this->logger->info('[Stripe Sync Worker] Sincronizando pagamento.', [
                'payment_id' => $payment->getId(),
                'stripe_status' => $stripeStatus
            ]);

            // Match de Status unificado
            match ($stripeStatus) {
                'succeeded' => $this->bus->dispatch(new ProcessApprovedPaymentMessage(
                    $payment->getId(), 
                    $paymentId, 
                    Gateway::STRIPE,
                    $payment->getStatus()
                )),

                'canceled' => $this->bus->dispatch(new ProcessCanceledPaymentMessage(
                    $payment->getId(), 
                    $paymentId, 
                    Gateway::STRIPE
                )),

                // Tratamos a expiração vinda direto do status da Session ou do Intent pendente
                'expired' => $this->bus->dispatch(new ProcessExpiredPaymentMessage(
                    $payment->getId(), 
                    $paymentId, 
                    Gateway::STRIPE
                )),

                // Se o status ainda é de "espera", mas o nosso banco diz que o tempo acabou
                'requires_payment_method', 'requires_confirmation', 'requires_action', 'open' => (function() use ($payment, $paymentId) {
                    if ($payment->isExpired()) {
                            $this->logger->info('[Stripe Sync Worker] Pagamento expirado por tempo limite local.', [
                                'payment_id' => $payment->getId(),
                                'expires_at' => $payment->getExpiresAt()?->format('Y-m-d H:i:s')
                            ]);
                        $this->bus->dispatch(new ProcessExpiredPaymentMessage(
                            $payment->getId(), 
                            $paymentId, 
                            Gateway::STRIPE
                        ));
                    }
                })(),

                default => null
            };

        } catch (\Throwable $e) {
            $this->logger->error('[Stripe Sync Worker] Falha ao sincronizar Intent.', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}