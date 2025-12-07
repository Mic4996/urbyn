<?php

namespace App\Service;

use App\Entity\UserConsole;
use App\Repository\UserConsoleRepository;

class ConsolePasswordChecker
{
    public function __construct(
        private readonly UserConsoleRepository $userConsoleRepository,
        private readonly UserConsoleManager $userConsoleManager
    ) {}

    public function configuredPassword(): ?UserConsole {
        /** @var UserConsole|null $consolePasswordEntity */
        $consolePasswordEntity = $this->userConsoleRepository->findOneBy([]);

        if (!$consolePasswordEntity) {
            // Se não houver senha configurada, retornamos false
            return null;
        }

        return $consolePasswordEntity;
    }

    /**
     * Verifica se a senha fornecida corresponde à senha armazenada no ConsolePassword.
     */
    public function check(string $password): bool
    {
        $consolePasswordEntity = $this->configuredPassword();
        if (!$consolePasswordEntity) {
            // Se não houver senha configurada, retornamos false
            return false;
        }

        return $this->userConsoleManager->isValid(
            $consolePasswordEntity->getPassword(), $password
        );
    }
}