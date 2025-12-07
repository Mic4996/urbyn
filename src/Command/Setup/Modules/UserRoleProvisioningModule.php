<?php

namespace App\Command\Setup\Modules;

use App\Entity\User;
use App\Enum\UserRole;
use App\Provider\AppProvider;
use App\Repository\UserRepository;
use App\Service\UserConsoleManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use RuntimeException;

class UserRoleProvisioningModule 
{
    public function __construct(
        private readonly AppProvider $appProvider,
        private readonly UserRepository $userRepository,
        private readonly UserConsoleManager $userConsoleManager,
        private readonly EntityManagerInterface $em
    ) {}
    
    public function executeWithUserEmail(
        Command $parentCommand, 
        SymfonyStyle $io, 
        InputInterface $input, 
        OutputInterface $output, 
        string $userEmail
    ): void
    {
        $io->section('🚨 Módulo de Provisionamento de Permissão de Admin');
        $helper = $parentCommand->getHelper('question');
        
        // AUTORIZAÇÃO: Solicitar Senha Privada da Aplicação
        $questionHash = new Question('SOLICITAÇÃO DE ADMIN: Digite a Senha Privada da Aplicação para autorizar: ');
        $questionHash->setHidden(true);
        $questionHash->setHiddenFallback(false);
        $password = $helper->ask($input, $output, $questionHash);

        if (!$this->userConsoleManager->isValid($this->appProvider->getAppHash(), $password)) {
            // Lança exceção para ser capturada pelo SetupCommand
            throw new RuntimeException('Senha Privada da Aplicação (app.hash) inválida. Ação negada.');
        }

        $io->success('Autorização verificada. Prosseguindo com a atribuição de permissão...');
        
        // ATRIBUIR A ROLE
        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => $userEmail]);

        if ($user === null) {
            throw new RuntimeException(sprintf('Usuário %s não encontrado durante o provisionamento de Role.', $userEmail));
        }

        // Adiciona a ROLE_ADMIN ao usuário
        $user->addRole(UserRole::ADMIN->value); 
        $this->em->flush();
        
        $io->success(sprintf('A permissão %s foi atribuída ao usuário %s. A Central de Comando será iniciada.', UserRole::ADMIN->value, $userEmail));
    }
}