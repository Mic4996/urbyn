<?php

namespace App\Security\Voter;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Provider\WorkspaceProfileProvider;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

class CommercialAccountVoter extends Voter
{
    public const ACCESS = 'COMMERCIAL_ACCOUNT_ACCESS';

    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESS;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // precisa estar logado
        if (!$user instanceof UserInterface) {
            return false;
        }

        // precisa ter role de manager
        if (!in_array('ROLE_COMMERCIAL_MANAGER', $user->getRoles(), true)) {
            return false;
        }

        // precisa existir um business no contexto
        $business = $this->workspaceProfileProvider->getProfile();
        if (!$business instanceof CommercialAccount) {
            return false;
        }
        
        // precisa ser dono do business
        return $business->getUser() === $user;
    }
}
