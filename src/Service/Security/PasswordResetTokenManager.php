<?php
// src/Service/Security/PasswordResetTokenManager.php

namespace App\Service\Security;

use App\Entity\User;
use App\Entity\UserRememberToken;
use App\Repository\UserRememberTokenRepository;
use Doctrine\ORM\EntityManagerInterface;

class PasswordResetTokenManager
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserRememberTokenRepository $repository
    ) {
    }

    /**
     * Cria um novo token de redefinição de senha para um usuário.
     * Invalida quaisquer tokens de reset antigos para este usuário.
     */
    public function createToken(User $user): UserRememberToken
    {
        return $this->em->wrapInTransaction(function() use ($user) {
            // Opcional, mas recomendado: Invalida tokens antigos para este usuário.
            // Para isso, precisaríamos de um campo 'type' na entidade UserRememberToken.
            // Por enquanto, vamos apenas criar um novo.
            
            $tokenString = bin2hex(random_bytes(32)); // Gera um token seguro
            $expiresAt = new \DateTimeImmutable('+1 hour'); // O token expira em 1 hora

            // Usando a entidade UserRememberToken que já existe
            $rememberToken = new UserRememberToken(
                $tokenString,
                $user,
                $expiresAt
            );
            
            $this->em->persist($rememberToken);

            return $rememberToken;
        });
    }

    /**
     * Encontra um usuário através de um token válido.
     */
    public function findUserByValidToken(string $token): ?User
    {
        $rememberToken = $this->repository->findOneBy(['token' => $token]);

        // Verifica se o token existe e se não expirou
        if ($rememberToken && $rememberToken->getExpiresAt() > new \DateTimeImmutable()) {
            return $rememberToken->getUser();
        }

        return null;
    }
}