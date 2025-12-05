<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\Product;
use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Bundles\PaymentBundle\Repository\ProductRepository;
use App\Entity\Subscription;
use App\Entity\User;
use App\Enum\SubscriptionStatus;
use App\Provider\UserProvider;
use App\Security\Exception\UserNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Subscription as StripeSubscription;

class SubscriptionService
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly LoggerInterface $logger,
        private readonly UserProvider $userProvider,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Processa a criação ou atualização de uma assinatura vinda do Stripe.
     */
    public function processSubscriptionUpdate(StripeSubscription $stripeSubscription): void
    {
        try {
            $user = $this->findUserByStripeSubscription($stripeSubscription);
            $product = $this->findProductByStripeData($stripeSubscription);

            $userSubscription = $user->getSubscription() ?? (new Subscription())->setUser($user);

            $this->syncAndPersistSubscriptionData($userSubscription, $stripeSubscription, $product);

        } catch (UserNotFoundException $e) {
            $this->logWarning('Tentativa de atualizar/criar assinatura para usuário inexistente.', $e, $stripeSubscription->id);
            throw $e;
        } catch (\Exception $e) {
            $userId = isset($user) ? $user->getId() : 'N/A';
            $this->logError('Falha ao processar a atualização da assinatura.', $e, $stripeSubscription->id, $userId);
            throw $e;
        }
    }

    /**
     * Processa o cancelamento de uma assinatura.
     */
    public function processSubscriptionCancellation(StripeSubscription $stripeSubscription): void
    {
        $this->updateLocalSubscriptionStatus(
            $stripeSubscription,
            SubscriptionStatus::CANCELED,
            'cancelamento'
        );
    }
    
    /**
     * Processa a pausa de uma assinatura.
     * Nota: O Stripe geralmente trata isso como uma atualização (`pause_collection`), 
     * mas ter um método separado pode ser útil para clareza.
     */
    public function processSubscriptionPause(StripeSubscription $stripeSubscription): void
    {
        $this->updateLocalSubscriptionStatus(
            $stripeSubscription,
            SubscriptionStatus::PAUSED,
            'pausa'
        );
    }

    /**
     * Lógica centralizada para atualizar o status da assinatura local.
     */
    private function updateLocalSubscriptionStatus(StripeSubscription $stripeSubscription, SubscriptionStatus $status, string $action): void
    {
        try {
            $userSubscription = $this->findUserSubscription($stripeSubscription);

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($userSubscription, $status) {
                $userSubscription->setSubscriptionStatus($status);
                $em->persist($userSubscription);
            });

        } catch (UserNotFoundException $e) {
            $this->logWarning("Tentativa de $action de assinatura para usuário inexistente.", $e, $stripeSubscription->id);
            throw $e;
        } catch (\Exception $e) {
            $userId = $e instanceof UserNotFoundException ? 'N/A' : $userSubscription->getUser()->getId();
            $this->logError("Falha ao persistir $action da assinatura.", $e, $stripeSubscription->id, $userId);
            throw $e;
        }
    }

    /**
     * Sincroniza os dados do Stripe com a entidade local e a persiste.
     */
    private function syncAndPersistSubscriptionData(Subscription $userSubscription, StripeSubscription $stripeSubscription, Product $product): void
    {

        $userSubscription
            ->setStripeId($stripeSubscription->id)
            ->setSubscriptionStatus($stripeSubscription->status)
            ->setTrialEndsAt($stripeSubscription->trial_end)
            ->setCurrentPeriodStart($stripeSubscription->items->data[0]->current_period_start)
            ->setCurrentPeriodEnd($stripeSubscription->items->data[0]->current_period_end)
            ->setProduct($product);

        $profileTypeValue = $product->getMetadataValue("profile_type");
        $profileType = PlanProfileType::tryFrom($profileTypeValue);
           
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($userSubscription, $profileType) {
            $user = $userSubscription->getUser();
            $role = $profileType->getRole();
            if(!$user->hasRole($role->value)){
                $user->addRole($role);
                $em->persist($user);
            }
            $em->persist($userSubscription);
        });
    }

    /**
     * Método auxiliar para encontrar o usuário a partir da assinatura do Stripe.
     */
    private function findUserByStripeSubscription(StripeSubscription $stripeSubscription): User
    {
        $customerId = is_string($stripeSubscription->customer) ? $stripeSubscription->customer : $stripeSubscription->customer->id;
        return $this->userProvider->resolve(null, null, $customerId);
    }
    
    /**
     * Método centralizado para buscar a assinatura do usuário local.
     */
    private function findUserSubscription(StripeSubscription $stripeSubscription): Subscription
    {
        $user = $this->findUserByStripeSubscription($stripeSubscription);
        $userSubscription = $user->getSubscription();

        if ($userSubscription === null || $userSubscription->getStripeId() !== $stripeSubscription->id) {
            throw new \RuntimeException("Assinatura local do usuário não corresponde à assinatura do Stripe.");
        }

        return $userSubscription;
    }
    
    /**
     * Busca o produto com base nos dados da assinatura do Stripe.
     * @throws \RuntimeException se o produto não for encontrado.
     */
    private function findProductByStripeData(StripeSubscription $stripeSubscription): Product
    {
        $productId = $stripeSubscription->items->data[0]->price->product;
        if ($productId instanceof \Stripe\Product){
            $productId = $productId->id;
        }
        $product = $this->productRepository->findOneBy(['stripeId' => $productId]);

        if ($product === null) {
            throw new \RuntimeException("Produto do Stripe ('$productId') não encontrado no banco de dados.");
        }
        
        return $product;
    }

    // MÉTODOS DE LOG REATORADOS PARA EVITAR REPETIÇÃO
    private function logError(string $message, \Throwable $e, string $subscriptionId, string|int $userId): void
    {
        $this->logger->error($message, [
            'userId' => $userId,
            'subscriptionId' => $subscriptionId,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);
    }

    private function logWarning(string $message, \Throwable $e, string $subscriptionId): void
    {
        $this->logger->warning($message, [
            'subscriptionId' => $subscriptionId,
            'error' => $e->getMessage(),
        ]);
    }
}