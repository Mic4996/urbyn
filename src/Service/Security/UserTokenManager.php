<?php

namespace App\Service\Security;

use App\Entity\User;
use App\Entity\UserToken;
use App\Enum\TokenPurpose;
use App\Repository\UserTokenRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Serviço responsável por criar e validar tokens associados aos usuários.
 */
class UserTokenManager
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserTokenRepository $repository
    ) {
    }

    /**
     * Cria e persiste um novo token, invalidando quaisquer outros existentes com o mesmo propósito.
     *
     * @param User $user O usuário para quem o token será criado.
     * @param TokenPurpose $tokenPurpose O propósito do token (ex.: confirmação de e-mail, redefinição de senha).
     * @param string $time String válida para DateTimeImmutable (ex.: '+1 hour', '+24 hours').
     *
     * @return UserToken O token criado e persistido no banco de dados.
     */
    public function createToken(User $user, TokenPurpose $tokenPurpose, string $time): UserToken
    {
        return $this->em->wrapInTransaction(function() use ($user, $tokenPurpose, $time) {
            
            // Invalida/remove quaisquer tokens antigos do mesmo tipo para este usuário.
            $this->invalidateExistingTokens($user, $tokenPurpose);
            
            // Cria o novo token.
            $tokenString = bin2hex(random_bytes(32));
            $expiresAt = new \DateTimeImmutable($time);

            $token = new UserToken(
                $tokenString,
                $user,
                $expiresAt,
                $tokenPurpose
            );
            
            $this->em->persist($token);

            // O flush é chamado automaticamente pelo wrapInTransaction
            return $token;
        });
    }

    /**
     * Encontra e remove todos os tokens existentes para um usuário com um propósito específico.
     */
    public function invalidateExistingTokens(User $user, TokenPurpose $purpose): void
    {
        $existingTokens = $this->repository->findBy([
            'user' => $user,
            'purpose' => $purpose
        ]);

        foreach ($existingTokens as $token) {
            $this->em->remove($token);
        }
    }

    /**
     * Busca um usuário a partir de um token válido (não expirado) e de um propósito específico.
     *
     * @param string $token O token a ser verificado.
     * @param TokenPurpose $tokenPurpose O propósito associado ao token (deve corresponder ao salvo).
     *
     * @return User|null O usuário associado ao token, ou null se o token não for encontrado ou estiver expirado.
     */
    public function findUserByValidToken(string $token, TokenPurpose $tokenPurpose): ?User
    {
        $token = $this->repository->findOneBy(['token' => $token, 'purpose' => $tokenPurpose]);

        // Verifica se o token existe e se não expirou
        if ($token && $token->getExpiresAt() > new \DateTimeImmutable()) {
            return $token->getUser();
        }

        return null;
    }
}
