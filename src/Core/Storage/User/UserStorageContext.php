<?php
// src/Core/Storage/User/UserStorageContext.php

namespace App\Core\Storage\User;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Fornece uma API de alto nível para gerenciar o armazenamento de um usuário específico.
 * Encapsula a lógica de interagir com o StorageManager e atualizar a entidade User.
 */
class UserStorageContext
{
    public function __construct(
        private User $user,
        private UserStorageManager $storageManager,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getPrivateDirectory(): string {
        return $this->storageManager->getOrCreateUserPrivateDirectory(
            $this->user
        );
    }

}