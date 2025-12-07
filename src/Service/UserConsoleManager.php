<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\UserConsole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserConsoleManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly PasswordHasherFactoryInterface $passwordHasherFactory,
        private readonly UserConsoleLogger $logger
    ) {}

    /**
     * Cria e persiste uma nova UserConsole para o usuário.
     */
    public function createPassword(User $user, string $plainPassword): UserConsole
    {
        $userConsole = new UserConsole();
        $userConsole->setUser($user);
        
        $hashedPassword = $this->hasher->hashPassword(
            $user,
            $plainPassword
        );
        $userConsole->setPassword($hashedPassword);
        
        $this->em->persist($userConsole);
        $this->em->flush();

        // LOG DA AÇÃO: REGISTRO DA CRIAÇÃO DA SENHA DE CONSOLE
        $this->logger->log(
            $userConsole,
            'PASSWORD_PROVISIONED',
            sprintf('Senha de Console provisionada (inicializada) para o User ID: %d (%s).', 
                $user->getId() ?? 0, 
                $user->getEmail()
            )
        );

        return $userConsole;
    }

    /**
     * Atualiza e persiste a nova senha de console para um UserConsole existente.
     * * @param UserConsole $userConsole O objeto UserConsole a ser modificado.
     * @param User $user A entidade User associada (necessária para o Hashing).
     * @param string $plainPassword A nova senha em texto plano.
     */
    public function updatePassword(UserConsole $userConsole, User $user, string $plainPassword): void
    {
        $hashedPassword = $this->hasher->hashPassword(
            $user,
            $plainPassword
        );
        $userConsole->setPassword($hashedPassword);
        $this->em->flush();
        
        // LOG DA AÇÃO: REGISTRO DA ATUALIZAÇÃO DA SENHA DE CONSOLE
        $this->logger->log(
            $userConsole,
            'PASSWORD_RESET',
            sprintf('Senha de Console redefinida (resetada) para o User ID: %d (%s).', 
                $user->getId() ?? 0,
                $user->getEmail()
            )
        );
    }

    public function isPasswordValid(User $user, string $plainPassword) {
        return $this->hasher->isPasswordValid($user, $plainPassword);
    }

    public function isValid(string $hashedStoredPassword, string $plainPassword): bool
    {
        // usa o mesmo hasher da classe User real
        $hasher = $this->passwordHasherFactory->getPasswordHasher(User::class);

        return $hasher->verify($hashedStoredPassword, $plainPassword);
    }
}