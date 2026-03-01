<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Entity\ExternalId;
use App\Entity\Subscription;
use App\Entity\User;
use App\Enum\ProfileType;
use App\Enum\SubscriptionStatus;
use App\Provider\UserProvider;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;
use Stripe\Subscription as StripeSubscription;

class SubscriptionService
{
    private StripeClient $stripe;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly LoggerInterface $logger,
        private readonly UserProvider $userProvider,
        private readonly EntityManagerInterface $em
    ) {
        $this->stripe = $this->stripeClientFactory->create();
    }

    public function handleSync(string $stripeSubId, string $action = 'update'): void
    {
        $user = null;

        try {

            $stripeSub = $this->stripe->subscriptions->retrieve($stripeSubId, [
                'expand' => ['items.data.price.product', 'items.data.price']
            ]);

            $user = $this->resolveUser($stripeSub);
            $subscription = $user->getSubscription() ?? (new Subscription())->setUser($user);

            // Sincronização centralizada
            $this->syncSubscription($subscription, $stripeSub);

            $this->em->persist($subscription);
            $this->em->flush();

        } catch (\Exception $e) {
            $this->logger->error("Erro no processamento da assinatura ($action): " . $e->getMessage(), [
                'stripe_id' => $stripeSub->id,
                'user' => isset($user) ? $user->getEmail() : 'unknown'
            ]);
            throw $e;
        }
    }

    private function getFeatures(string $productId): array {

        $productFeatures = $this->stripe->products->allFeatures($productId, [
            'limit' => 100
        ]);

        $features = [];

        foreach ($productFeatures->data as $item) {
            $feature = $item->entitlement_feature;
            $features[$feature->lookup_key] = array_merge(
                $feature->metadata->toArray() ?? [],
                [
                    'name' => $feature->name
                ]
            );
        }

        return $features;
    }

    private function syncSubscription(Subscription $sub, StripeSubscription $stripeSub): void
    {
        $product = $stripeSub->items->data[0]->price->product;
        $features = $this->getFeatures($product->id);

        $productMetadata = $stripeSub->items->data[0]->price->product->metadata->toArray();
        $profileType = ProfileType::from($productMetadata['profile_type']);

        $price = $stripeSub->items->data[0]->price;

        $sub->setStripeId($stripeSub->id)
            ->setStatus(SubscriptionStatus::tryFrom($stripeSub->status) ?? SubscriptionStatus::INCOMPLETE)
            ->setName($product->name)
            ->setPrice($price->unit_amount ?? 0)
            ->setFeatures($features)
            ->setProfileType($profileType)
            ->setTrialEndsAt($stripeSub->trial_end)
            ->setCurrentPeriodStart($stripeSub->items->data[0]->current_period_start)
            ->setCurrentPeriodEnd($stripeSub->items->data[0]->current_period_end);
    }

    private function resolveUser(StripeSubscription $stripeSub): User
    {
        $customerId = is_string($stripeSub->customer) ? $stripeSub->customer : $stripeSub->customer->id;
        return $this->userProvider->resolve(null, null, $customerId);
    }

    /**
     * Busca a assinatura ativa do cliente diretamente na API do Stripe.
     */
    public function syncFromStripeByCustomer(User $user): void
    {
        
        $customerId = $this->userProvider->getExternalId(ExternalId::PROVIDER_STRIPE_CUSTOMER_ID);

        if (!$customerId) {
            $this->logger->info("Nenhum customer_id encontrado para o usuário: " . $user->getEmail());
            return;
        }

        // Buscamos a assinatura mais recente que dê acesso ao sistema
        $stripeSubscriptions = $this->stripe->subscriptions->all([
            'customer' => $customerId,
            'status' => 'all',
            'limit' => 1,
        ]);

        $stripeSub = $stripeSubscriptions->data[0] ?? null;
        if (!$stripeSub) {
            $this->logger->info("Nenhuma assinatura ativa encontrada no Stripe para: " . $user->getEmail());
            return;
        }

        $this->handleSync($stripeSub->id, 'manual_sync');
    }
}