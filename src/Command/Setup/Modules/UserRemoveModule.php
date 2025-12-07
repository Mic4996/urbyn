<?php

namespace App\Command\Setup\Modules;

use App\Command\Setup\AbstractSetupModule;
use App\Entity\User;
use App\Entity\UserConsole;
use App\Provider\AppProvider;
use App\Repository\UserRepository;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleLogger;
use App\Service\UserConsoleManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpKernel\KernelInterface;

#[AutoconfigureTag('setup.module')]
class UserRemoveModule extends AbstractSetupModule
{
    private const ALLOWED_ENVS = ['dev', 'test'];

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserConsoleLogger $logger,
        private readonly KernelInterface $kernel,
        AppProvider $appProvider, 
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string
    {
        return 'user_remove';
    }

    public function getLabel(): string
    {
        return 'Remover Usuário (APENAS DEV/TEST)';
    }

    /**
     * Restringe a execução do módulo apenas para ambientes de desenvolvimento e teste.
     */
    public function isAvailable(): bool
    {
        $currentEnv = $this->kernel->getEnvironment();
        return in_array($currentEnv, self::ALLOWED_ENVS);
    }

    public function execute(Command $parentCommand, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->title('⛔️ Remoção de Usuário');
        $io->note('Este módulo só está disponível nos ambientes ' . implode(' ou ', self::ALLOWED_ENVS) . '.');

        $helper = $parentCommand->getHelper('question');
        $question = new Question('E-mail do usuário a ser removido: ');
        $email = $helper->ask($input, $output, $question);

        if (empty($email)) {
            $io->note('Operação cancelada: E-mail não fornecido.');
            return;
        }

        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            $io->error(sprintf('Usuário com o e-mail "%s" não encontrado.', $email));
            return;
        }

        $io->note(sprintf('Usuário encontrado: "%s" (%s).', $user->getFirstName() ?: 'N/A', $user->getEmail()));

        if ($io->confirm('⚠️ CONFIRMAÇÃO CRÍTICA: Tem certeza que deseja remover este usuário? Esta ação é IRREVERSÍVEL.')) {
            try {
                $this->entityManager->remove($user);
                $this->entityManager->flush();
                
                $io->success(sprintf('Usuário "%s" removido com sucesso.', $email));
                
                // LOG DE AUDITORIA (SUCESSO)
                $this->logger->log(
                    $userConsole,
                    'USER_REMOVED',
                    sprintf('Usuário de e-mail "%s" (ID: %d) removido com sucesso.', $email, $user->getId() ?? 0)
                );

            } catch (\Exception $e) {
                $io->error(sprintf('Ocorreu um erro ao tentar remover o usuário: %s', $e->getMessage()));
                
                // LOG DE AUDITORIA (FALHA)
                $this->logger->log(
                    $userConsole,
                    'USER_REMOVE_FAILURE',
                    sprintf('Falha ao remover usuário de e-mail "%s". Erro: %s', $email, $e->getMessage())
                );
            }
        } else {
            $io->info('Remoção do usuário cancelada pelo usuário.');
            
            // LOG DE AUDITORIA (CANCELAMENTO)
            $this->logger->log(
                $userConsole,
                'USER_REMOVE_CANCELLED',
                sprintf('Tentativa de remoção do usuário "%s" cancelada.', $email)
            );
        }
    }
}