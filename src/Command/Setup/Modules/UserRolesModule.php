<?php

namespace App\Command\Setup\Modules;

use App\Command\Setup\AbstractSetupModule;
use App\Entity\User;
use App\Entity\UserConsole;
use App\Enum\UserRole;
use App\Provider\AppProvider;
use App\Repository\UserRepository;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleLogger;
use App\Service\UserConsoleManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('setup.module')]
class UserRolesModule extends AbstractSetupModule
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
        private readonly UserConsoleLogger $logger,
        AppProvider $appProvider,
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string
    {
        return 'user_roles_manager';
    }

    public function getLabel(): string
    {
        return 'Gerenciar Papéis de Usuário';
    }
    
    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->newLine();
        $io->section('👥 Gerenciamento de Papéis');
        $helper = $command->getHelper('question');
        
        // Solicita o e-mail do usuário
        $email = $helper->ask(
            $input, 
            $output, 
            new Question('E-mail do usuário para gerenciar os papéis: ')
        );

        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if ($user === null) {
            $io->error(sprintf('Usuário com e-mail "%s" não encontrado.', $email));
            return;
        }

        // Exibir os roles atuais do usuário
        $io->title(sprintf('Gerenciando papéis para o usuário: %s', $email));
        $currentRoles = $user->getRoles();
        $io->listing($currentRoles);

        // Perguntar o que o admin deseja fazer
        $question = new ChoiceQuestion(
            'Você deseja adicionar ou remover um papel?',
            ['Adicionar', 'Remover', 'Cancelar'],
            0
        );
        $action = $helper->ask($input, $output, $question);

        switch ($action) {
            case 'Adicionar':
                $this->addRole($command, $io, $input, $output, $user, $userConsole); // Passando $userConsole
                break;
            case 'Remover':
                $this->removeRole($command, $io, $input, $output, $user, $userConsole); // Passando $userConsole
                break;
            case 'Cancelar':
                $io->note('Operação cancelada.');
                break;
        }
    }

    private function addRole(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, User $user, UserConsole $userConsole): void
    {
        $helper = $command->getHelper('question');
        $availableRoles = array_map(fn(UserRole $role) => $role->value, UserRole::cases());

        $question = new ChoiceQuestion(
            'Escolha o papel que deseja adicionar (ou digite um nome, como ROLE_TESTE)',
            $availableRoles
        );
        $roleToAdd = $helper->ask($input, $output, $question);

        if (in_array($roleToAdd, $user->getRoles())) {
            $io->warning(sprintf('Usuário "%s" já possui a role "%s".', $user->getEmail(), $roleToAdd));
            return;
        }

        // Se for um papel sensível, solicita a senha do Console (a senha mestra da aplicação)
        if (UserRole::isSensitive($roleToAdd)) {
            // Usa o método da classe abstrata
            if (!$this->confirmAppHash($command, $io, $input, $output, 'adição do papel ' . $roleToAdd)) { 
                $io->error('Adição de papel sensível cancelada devido à falha na autorização App Hash.');
                $this->logger->log(
                    $userConsole,
                    'USER_ROLE_ADD_FAILURE',
                    sprintf('Tentativa falha de adicionar o papel sensível "%s" ao usuário "%s" (ID: %d) por falha no App Hash.', $roleToAdd, $user->getEmail(), $user->getId() ?? 0)
                );
                return;
            }
        }
        
        $user->addRole($roleToAdd);
        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Papel "%s" adicionado para o usuário "%s" com sucesso!', $roleToAdd, $user->getEmail()));
        
        // LOG DE AUDITORIA (SUCESSO)
        $this->logger->log(
            $userConsole,
            'USER_ROLE_ADDED',
            sprintf('Papel "%s" adicionado ao usuário "%s" (ID: %d). Papéis atuais: %s', $roleToAdd, $user->getEmail(), $user->getId() ?? 0, implode(', ', $user->getRoles()))
        );
    }

    private function removeRole(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, User $user, UserConsole $userConsole): void
    {
        $currentRoles = $user->getRoles();
        
        // Garante que ROLE_USER não pode ser removido (caso exista no enum)
        $removableRoles = array_filter($currentRoles, fn(string $role) => $role !== UserRole::USER->value);

        if (empty($removableRoles) || count($currentRoles) === 0) {
            $io->warning('O usuário não possui papéis removíveis (além de ROLE_USER, se aplicável).');
            return;
        }

        $helper = $command->getHelper('question');
        $question = new ChoiceQuestion(
            'Escolha o papel que deseja remover',
            $removableRoles
        );
        $roleToRemove = $helper->ask($input, $output, $question);

        // Se for um papel sensível, solicita a senha do Console (a senha mestra da aplicação)
        if (UserRole::isSensitive($roleToRemove)) {
            // Usa o método da classe abstrata
            if (!$this->confirmAppHash($command, $io, $input, $output, 'remoção do papel ' . $roleToRemove)) { // CHAMADA MODIFICADA
                $io->error('Remoção de papel sensível cancelada devido à falha na autorização App Hash.');
                $this->logger->log(
                    $userConsole,
                    'USER_ROLE_REMOVE_FAILURE',
                    sprintf('Tentativa falha de remover o papel sensível "%s" do usuário "%s" (ID: %d) por falha no App Hash.', $roleToRemove, $user->getEmail(), $user->getId() ?? 0)
                );
                return;
            }
        }
        
        if (!$io->confirm(sprintf('Tem certeza que deseja remover o papel "%s" do usuário "%s"?', $roleToRemove, $user->getEmail()))) {
            $io->note('Operação de remoção cancelada.');
            return;
        }
        
        $user->removeRole($roleToRemove);
        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Papel "%s" removido para o usuário "%s" com sucesso!', $roleToRemove, $user->getEmail()));
        
        // LOG DE AUDITORIA (SUCESSO)
        $this->logger->log(
            $userConsole,
            'USER_ROLE_REMOVED',
            sprintf('Papel "%s" removido do usuário "%s" (ID: %d). Papéis atuais: %s', $roleToRemove, $user->getEmail(), $user->getId() ?? 0, implode(', ', $user->getRoles()))
        );
    }
}