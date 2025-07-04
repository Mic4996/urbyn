<?php
// src/Core/Storage/User/UserStorageFactory.php

namespace App\Core\Storage\User;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class UserStorageFactory
{
    public function __construct(
        private UserStorageManager $storageManager,
        private EntityManagerInterface $em
    ) {
    }

    /**
     * Cria um contexto de armazenamento para um usuário específico.
     */
    public function create(User $user): UserStorageContext
    {
        return new UserStorageContext($user, $this->storageManager, $this->em);
    }
}