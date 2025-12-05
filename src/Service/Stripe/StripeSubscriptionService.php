<?php

namespace App\Service\Stripe;

use App\Entity\Product;
use App\Entity\User;
use App\Entity\UserSubscription;
use App\Enum\SubscriptionStatus;
use App\Factory\StripeClientFactory;
use App\Repository\ProductRepository;
use App\Security\Exception\UserNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;
use Stripe\Subscription as StripeSubscription;

/**
 * @deprecated
 */
class StripeSubscriptionService
{

    private StripeClient $stripeClient;

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly LoggerInterface $logger,
        private readonly StripeUserResolverService $stripeUserResolver,
        private readonly EntityManagerInterface $em,
        StripeClientFactory $stripeClientFactory
    ) {
        $this->stripeClient = $stripeClientFactory->create();
    }

    /**
     * Processa a criação ou atualização de uma assinatura vinda do Stripe.
     */
    public function processSubscriptionUpdate(StripeSubscription $stripeSubscription): void
    {
        try {
            $user = $this->findUserByStripeSubscription($stripeSubscription);
            $product = $this->findProductByStripeData($stripeSubscription);

            $userSubscription = $user->getSubscription() ?? (new UserSubscription())->setUser($user);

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
    private function syncAndPersistSubscriptionData(UserSubscription $userSubscription, StripeSubscription $stripeSubscription, Product $product): void
    {

        $userSubscription
            ->setSubscriptionId($stripeSubscription->id)
            ->setSubscriptionStatus($stripeSubscription->status)
            ->setTrialEndsAt($stripeSubscription->trial_end)
            ->setCurrentPeriodStart($stripeSubscription->items->data[0]->current_period_start)
            ->setCurrentPeriodEnd($stripeSubscription->items->data[0]->current_period_end)
            ->setProduct($product);
           
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($userSubscription, $product) {
            $user = $userSubscription->getUser();
            $role = $product->getProductType()->getRole();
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
        $customer = $this->stripeClient->customers->retrieve($customerId);
        
        return $this->stripeUserResolver->resolveByCustomer($customer);
    }
    
    /**
     * Método centralizado para buscar a assinatura do usuário local.
     */
    private function findUserSubscription(StripeSubscription $stripeSubscription): UserSubscription
    {
        $user = $this->findUserByStripeSubscription($stripeSubscription);
        $userSubscription = $user->getSubscription();

        if ($userSubscription === null || $userSubscription->getSubscriptionId() !== $stripeSubscription->id) {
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
        $product = $this->productRepository->findOneBy(['productId' => $productId]);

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