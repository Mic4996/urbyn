<?php

namespace App\Service\Stripe;

use App\Entity\User;
use App\Entity\ExternalId;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\ExternalIdRepository;
use App\Security\Exception\CustomerAlreadyAssociatedException;
use App\Security\Exception\CustomerIdAlreadyInUseException;

/**
 * @deprecated
 */
class StripeCustomerManager
{
    // Constante para o nome do provedor Stripe Customer ID
    public const PROVIDER_STRIPE_CUSTOMER = 'stripe_customer_id';

    public function __construct(
        private EntityManagerInterface $em,
        private ExternalIdRepository $externalIdRepository,
    ) {}

    /**
     * Associa um Customer ID da Stripe a um usuário.
     * Cria ou atualiza o ExternalId existente.
     */
    public function setStripeCustomerId(User $user, string $stripeCustomerId): ExternalId
    {
        // Tenta encontrar um ExternalId existente para este usuário e provedor
        $externalId = $this->externalIdRepository->findOneBy([
            'user' => $user,
            'provider' => self::PROVIDER_STRIPE_CUSTOMER
        ]);

        if (!$externalId) {
            // Se não existir, cria um novo
            $externalId = new ExternalId(self::PROVIDER_STRIPE_CUSTOMER, $stripeCustomerId);
            $externalId->setUser($user); // Associa ao usuário
            $this->em->persist($externalId);
        } else {
            // Se existir, atualiza o identificador e a data de sincronização
            $externalId->setIdentifier($stripeCustomerId);
            $externalId->updateSyncDate(); // Método que você já tem na sua entidade ExternalId
        }

        $this->em->flush(); // Persiste as mudanças
        return $externalId;
    }

    /**
     * Obtém o Customer ID da Stripe para um usuário.
     */
    public function getStripeCustomerId(User $user): ?string
    {
        /** @var ExternalId|null $externalId */
        $externalId = $this->externalIdRepository->findOneBy([
            'user' => $user,
            'provider' => self::PROVIDER_STRIPE_CUSTOMER
        ]);

        return $externalId?->getIdentifier();
    }

    /**
     * Desassocia (remove) o Customer ID da Stripe de um usuário.
     * Isso é o equivalente a $user->setCustomerId(null);
     */
    public function removeStripeCustomerId(User $user): void
    {
        /** @var ExternalId|null $externalId */
        $externalId = $this->externalIdRepository->findOneBy([
            'user' => $user,
            'provider' => self::PROVIDER_STRIPE_CUSTOMER
        ]);

        if ($externalId) {
            $this->em->remove($externalId);
            $this->em->flush();
        }
    }


    /**
     * Garante que a operação de associação do customer ID pode ser executada com segurança.
     *
     * @throws CustomerAlreadyAssociatedException Se o usuário já possui um customer ID para Stripe.
     * @throws CustomerIdAlreadyInUseException Se o novo customer ID já estiver em uso por outro usuário.
     */
    public function validatePreconditions(User $user, string $newCustomerId): void
    {
        // 1. Impede a sobrescrita de um customer ID existente no *mesmo* usuário
        // Busca um ExternalId para este usuário e provedor Stripe Customer ID
        $existingExternalIdForUser = $this->externalIdRepository->findOneBy([
            'user' => $user,
            'provider' => self::PROVIDER_STRIPE_CUSTOMER
        ]);

        // Se já existe um ExternalId para este usuário e provedor, e o identificador é diferente do novo
        if ($existingExternalIdForUser && $existingExternalIdForUser->getIdentifier() !== $newCustomerId) {
            throw new CustomerAlreadyAssociatedException(sprintf(
                'O usuário %d já possui um customer ID Stripe associado (%s).',
                $user->getId(),
                $existingExternalIdForUser->getIdentifier()
            ));
        }

        // 2. Garante que o customer ID não está duplicado em *outro* usuário
        // Busca um ExternalId com o novo customer ID para o provedor Stripe Customer
        $existingExternalIdWithNewCustomerId = $this->externalIdRepository->findOneBy([
            'identifier' => $newCustomerId,
            'provider' => self::PROVIDER_STRIPE_CUSTOMER
        ]);

        // Se encontrou um ExternalId com o novo customer ID,
        // e este ExternalId pertence a um usuário diferente do atual ($user)
        if ($existingExternalIdWithNewCustomerId && $existingExternalIdWithNewCustomerId->getUser()->getId() !== $user->getId()) {
            throw new CustomerIdAlreadyInUseException(sprintf(
                'O customer ID Stripe %s já está em uso pelo usuário %d.',
                $newCustomerId,
                $existingExternalIdWithNewCustomerId->getUser()->getId()
            ));
        }
    }

}