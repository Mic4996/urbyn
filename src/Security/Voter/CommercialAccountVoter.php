<?php

namespace App\Security\Voter;

use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class CommercialAccountVoter extends Voter
{
    public const ACCESS = 'COMMERCIAL_ACCOUNT_ACCESS';

    public function __construct(
        private readonly BusinessContext $businessContext
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESS;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        return $this->businessContext->getCommercialAccount() !== null;
    }
}
