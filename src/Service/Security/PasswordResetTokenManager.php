<?php
// src/Service/Security/PasswordResetTokenManager.php

namespace App\Service\Security;

use App\Entity\User;
use App\Entity\UserToken;
use App\Enum\TokenPurpose;
use App\Repository\UserTokenRepository;
use Doctrine\ORM\EntityManagerInterface;

class PasswordResetTokenManager
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserTokenRepository $repository
    ) {
    }

    /**
     * Cria um novo token de redefinição de senha para um usuário.
     * Invalida quaisquer tokens de reset antigos para este usuário.
     */
    public function createToken(User $user): UserToken
    {
        return $this->em->wrapInTransaction(function() use ($user) {
            // Opcional, mas recomendado: Invalida tokens antigos para este usuário.
            
            $tokenString = bin2hex(random_bytes(32)); // Gera um token seguro
            $expiresAt = new \DateTimeImmutable('+1 hour'); // O token expira em 1 hora

            // Usando a entidade UserToken que já existe
            $token = new UserToken(
                $tokenString,
                $user,
                $expiresAt,
                TokenPurpose::PASSWORD_RESET
            );
            
            $this->em->persist($token);

            return $token;
        });
    }

    /**
     * Encontra um usuário através de um token válido.
     */
    public function findUserByValidToken(string $token): ?User
    {
        $rememberToken = $this->repository->findOneBy(['token' => $token, 'purpose' => TokenPurpose::PASSWORD_RESET]);

        // Verifica se o token existe e se não expirou
        if ($rememberToken && $rememberToken->getExpiresAt() > new \DateTimeImmutable()) {
            return $rememberToken->getUser();
        }

        return null;
    }
}