<?php

declare(strict_types=1);

namespace App\Service\Security;

use App\Entity\User;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;

class GoogleAccountManager
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    public function disconnect(User $user): bool
    {
        $googleAccount = $user->getGoogleAccount();

        if (!$googleAccount) {
            return false;
        }

        if (!$user->hasNativeAuth()) {
            throw new UserFacingException('Você precisa cadastrar uma senha antes de desconectar sua conta do Google.');
        }
        
        $user->setGoogleAccount(null);
        $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($user, $googleAccount) {
            $em->remove($googleAccount);
            $em->persist($user);
        });

        return true;
    }

    public function isConnected(User $user): bool
    {
        return $user->getGoogleAccount() !== null;
    }
}
