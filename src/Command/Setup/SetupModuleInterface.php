<?php

namespace App\Command\Setup;

use App\Entity\UserConsole;
use App\Service\UserConsoleLogger;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

interface SetupModuleInterface
{
    /**
     * Retorna o nome da chave do módulo (usado no modo direto e interno).
     */
    public function getModuleName(): string;

    /**
     * Retorna o rótulo amigável para exibição no menu.
     */
    public function getLabel(): string;

    /**
     * Executa a lógica principal do módulo.
     * @param Command $parentCommand O comando principal que executa este módulo.
     */
    public function execute(Command $parentCommand, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void;

    public function confirmPassword(Command $parentCommand, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole, UserConsoleLogger $logger): bool;
}