<?php

namespace App\Service\Stripe;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Factory\StripeClientFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;
use Stripe\Subscription as StripeSubscription;
use Stripe\Exception\ApiErrorException;

class StripeCustomerSynchronizer
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly UserRepository $userRepository,
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly StripeCustomerManager $stripeCustomerManager,
        private readonly StripeCustomerService $stripeCustomerService,
        private readonly PaymentMethodService $paymentMethodService,
        private readonly StripeSubscriptionService $stripeSubscriptionService
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    /**
     * Sincroniza um cliente Stripe com base no e-mail do usuário local.
     * Cria o cliente na Stripe se ele não existir, ou recupera um existente.
     * Sincroniza o ExternalId, os PaymentMethods e a assinatura ativa do cliente.
     *
     * @param string $userEmail O e-mail do usuário local.
     * @return User O usuário local com os dados do cliente Stripe sincronizados.
     * @throws \RuntimeException Se o usuário não for encontrado ou houver erro crítico na API Stripe.
     */
    public function synchronizeCustomerByEmail(string $userEmail): User
    {
        $this->logger->info(sprintf('Iniciando sincronização do cliente Stripe para o e-mail: %s', $userEmail));

        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => $userEmail]);

        if ($user === null) {
            throw new \RuntimeException(sprintf('Usuário com e-mail "%s" não encontrado no banco de dados local.', $userEmail));
        }

        try {
            return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($user, $userEmail) {
                // 1. Sincroniza/Cria o cliente Stripe
                $stripeCustomer = $this->stripeCustomerService->create(
                    $user->getEmail(),
                    (string) $user->getId(),
                    $user->getFullName()
                );

                if ($stripeCustomer === null) {
                    throw new \RuntimeException(sprintf('Falha inesperada ao criar/recuperar cliente Stripe para o usuário %s.', $userEmail));
                }

                // Associa o Customer ID ao usuário local via ExternalId
                $this->stripeCustomerManager->setStripeCustomerId($user, $stripeCustomer->id);
                $this->logger->info(sprintf('Cliente Stripe "%s" associado/atualizado para o usuário %s.', $stripeCustomer->id, $userEmail));

                // 2. Sincroniza PaymentMethods (cartões)
                $paymentMethods = $this->stripeClient->customers->allPaymentMethods(
                    $stripeCustomer->id,
                    ['type' => 'card', 'limit' => 100]
                );

                foreach ($paymentMethods->data as $paymentMethod) {
                    /** @var \Stripe\PaymentMethod $paymentMethod */
                    $this->paymentMethodService->handlePaymentMethodAttached($paymentMethod);
                    $this->logger->info(sprintf('PaymentMethod "%s" sincronizado para o cliente "%s".', $paymentMethod->id, $stripeCustomer->id));
                }

                // --- SINCRONIZAR A ASSINATURA ATIVA/EM TESTE DO CLIENTE ---
                $this->logger->info(sprintf('Buscando todas as assinaturas para o cliente Stripe "%s" e filtrando por status ativo/em teste.', $stripeCustomer->id));
                $allSubscriptions = $this->stripeClient->subscriptions->all([
                    'customer' => $stripeCustomer->id,
                    'status' => 'all', // Obter todas as assinaturas
                    'limit' => 10, // Ajuste o limite se um cliente puder ter muitas assinaturas
                ]);

                $foundActiveSubscription = null;
                foreach ($allSubscriptions->data as $subscription) {
                    /** @var StripeSubscription $subscription */
                    // Considera 'active' ou 'trialing' como status de "assinatura em andamento"
                    if (in_array($subscription->status, ['active', 'trialing'], true)) {
                        $foundActiveSubscription = $subscription;
                        break; // Pega a primeira encontrada. Se houver múltiplas ativas, pode ser necessária uma lógica mais complexa.
                    }
                }

                if ($foundActiveSubscription) {
                    // Reutiliza a lógica de processamento de assinatura do StripeSubscriptionService
                    $this->stripeSubscriptionService->processSubscriptionUpdate($foundActiveSubscription);
                    $this->logger->info(sprintf('Assinatura Stripe "%s" (Status: %s) sincronizada para o usuário %s.', $foundActiveSubscription->id, $foundActiveSubscription->status, $userEmail));
                } else {
                    // Se não há assinatura ativa/em teste, garantir que a assinatura local seja removida/desativada
                    if ($user->getSubscription()) {
                        $this->em->remove($user->getSubscription());
                        $this->em->flush();
                        $this->logger->info(sprintf('Nenhuma assinatura ativa/em teste encontrada na Stripe para o usuário %s. Assinatura local removida.', $userEmail));
                    } else {
                        $this->logger->info(sprintf('Nenhuma assinatura ativa/em teste encontrada na Stripe para o usuário %s e nenhuma assinatura local para remover.', $userEmail));
                    }
                }

                $this->logger->info(sprintf('Sincronização do cliente Stripe para o e-mail: %s concluída.', $userEmail));
                return $user;
            });

        } catch (ApiErrorException $e) {
            $this->logger->error(sprintf('Erro na API Stripe durante a sincronização do cliente %s: %s', $userEmail, $e->getMessage()), ['exception' => $e]);
            throw new \RuntimeException(sprintf('Erro na API Stripe ao sincronizar cliente %s: %s', $userEmail, $e->getMessage()), 0, $e);
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Erro inesperado durante a sincronização do cliente %s: %s', $userEmail, $e->getMessage()), ['exception' => $e]);
            throw new \RuntimeException(sprintf('Erro inesperado ao sincronizar cliente %s: %s', $userEmail, $e->getMessage()), 0, $e);
        }
    }
}