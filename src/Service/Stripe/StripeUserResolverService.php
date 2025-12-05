<?php

namespace App\Service\Stripe;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Exception\UserNotFoundException;
use Stripe\Customer as StripeCustomer;

/**
 * @deprecated
 */
class StripeUserResolverService
{
    public function __construct(
        private UserRepository $userRepository
    ) {}

    /**
     * Resolve o usuário a partir dos dados fornecidos pelo Stripe.
     *
     * Ordem de busca:
     * 1. Pelo user_id (metadata)
     * 2. Pelo email
     * 3. Pelo customer_id
     *
     * @throws UserNotFoundException
     */
    public function resolve(?string $userId, ?string $email, ?string $customerId): User
    {
        if ($userId !== null) {
            $user = $this->userRepository->find($userId);
            if ($user !== null) {
                return $user;
            }
        }

        if ($email !== null) {
            $user = $this->userRepository->findOneBy(['email' => $email]);
            if ($user !== null) {
                return $user;
            }
        }

        if ($customerId !== null) {
            $user = $this->userRepository->findOneBy(['customerId' => $customerId]);
            if ($user !== null) {
                return $user;
            }
        }

        throw new UserNotFoundException("Usuário não encontrado para dados Stripe fornecidos.");
    }

    public function resolveByCustomer(StripeCustomer $stripeCustomer): User
    {
        $customerId = $stripeCustomer->id ?? null;
        $email = $stripeCustomer->email ?? null;
        $metadata = $stripeCustomer->metadata ?? [];
        $userId = is_array($metadata) ? $metadata['user_id'] ?? null : null;

        return $this->resolve($userId, $email, $customerId);
    }

}
