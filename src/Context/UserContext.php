<?php

namespace App\Context;

use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\User;
use App\Entity\UserSubscription;

class UserContext
{
    public function __construct(private Security $security) {}

    public function getUser(): ?User
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $user : null;
    }

    /**
     * Obtem a assinatura do usuário autenticado.
     * 
     * @return UserSubscription|null 
     */
    public function getSubscription(): ?UserSubscription
    {
        return $this->getUser()?->getSubscription();
    }
    
    /**
     * Obtem o ID do cliente associado ao usuário autenticado.
     */
    /* public function getCustomerId(): ?string
    {
        $user = $this->getUser();
        return $user?->getCustomerId();
    } */
}
