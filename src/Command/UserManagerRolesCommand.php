<?php

namespace App\Command;

use App\Entity\User;
use App\Enum\UserRole;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:user:manager-roles',
    description: 'Gerencia os papéis (roles) de um usuário de forma interativa.',
    aliases: ['app:user:roles']
)]
class UserManagerRolesCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'O e-mail do usuário para gerenciar os papéis.')
            ->setHelp('Este comando permite adicionar ou remover papéis de um usuário de forma interativa. Ele valida a existência dos papéis e, para roles sensíveis como "SUPER_ADMIN", solicita a senha de confirmação.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');

        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if ($user === null) {
            $io->error(sprintf('Usuário com e-mail "%s" não encontrado.', $email));
            return Command::FAILURE;
        }

        // 1. Exibir os roles atuais do usuário
        $io->title(sprintf('Gerenciando papéis para o usuário: %s', $email));
        $currentRoles = $user->getRoles();
        $io->listing($currentRoles);

        // 2. Perguntar o que o admin deseja fazer
        $helper = $this->getHelper('question');
        $question = new ChoiceQuestion(
            'Você deseja adicionar ou remover um papel?',
            ['Adicionar', 'Remover', 'Cancelar'],
            0 // Valor padrão 'Adicionar'
        );
        $question->setErrorMessage('Opção inválida: %s');

        $action = $helper->ask($input, $output, $question);

        switch ($action) {
            case 'Adicionar':
                return $this->addRole($input, $output, $user, $io);
            case 'Remover':
                return $this->removeRole($input, $output, $user, $io);
            case 'Cancelar':
                $io->note('Operação cancelada.');
                return Command::SUCCESS;
        }

        return Command::SUCCESS;
    }

    private function addRole(InputInterface $input, OutputInterface $output, User $user, SymfonyStyle $io): int
    {
        $helper = $this->getHelper('question');
        $availableRoles = array_map(fn(UserRole $role) => $role->value, UserRole::cases());

        $question = new ChoiceQuestion(
            'Escolha o papel que deseja adicionar (ou digite um nome, como ROLE_TESTE)',
            $availableRoles
        );
        $question->setErrorMessage('Papel inválido.');
        $roleToAdd = $helper->ask($input, $output, $question);

        // Verifica se o papel já existe no usuário
        if (in_array($roleToAdd, $user->getRoles())) {
            $io->warning(sprintf('Usuário "%s" já possui a role "%s".', $user->getEmail(), $roleToAdd));
            return Command::SUCCESS;
        }

        // Se for um papel sensível, solicita a senha
        if (UserRole::isSensitive($roleToAdd)) {
            if (!$this->isPasswordValid($input, $output, $user, $io)) {
                return Command::FAILURE;
            }
        }
        
        $user->addRole($roleToAdd);
        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Papel "%s" adicionado para o usuário "%s" com sucesso!', $roleToAdd, $user->getEmail()));

        return Command::SUCCESS;
    }

    private function removeRole(InputInterface $input, OutputInterface $output, User $user, SymfonyStyle $io): int
    {
        $currentRoles = $user->getRoles();
        if (empty($currentRoles)) {
            $io->warning('O usuário não possui papéis para remover.');
            return Command::SUCCESS;
        }

        $helper = $this->getHelper('question');
        $question = new ChoiceQuestion(
            'Escolha o papel que deseja remover',
            $currentRoles
        );
        $question->setErrorMessage('Papel inválido.');
        $roleToRemove = $helper->ask($input, $output, $question);

        // Confirmação de remoção
        if (!$io->confirm(sprintf('Tem certeza que deseja remover o papel "%s" do usuário "%s"?', $roleToRemove, $user->getEmail()))) {
            $io->note('Operação de remoção cancelada.');
            return Command::SUCCESS;
        }
        
        // Remove o papel
        $user->removeRole($roleToRemove);
        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Papel "%s" removido para o usuário "%s" com sucesso!', $roleToRemove, $user->getEmail()));

        return Command::SUCCESS;
    }

    private function isPasswordValid(InputInterface $input, OutputInterface $output, User $user, SymfonyStyle $io): bool
    {
        if (!$user->hasNativeAuth()) {
            $io->warning(sprintf('O usuário "%s" primeiro deve definir uma senha de acesso à conta.', $user->getEmail()));
            return false;
        }

        $io->note('Para adicionar este papel sensível, precisamos confirmar a sua identidade.');

        $helper = $this->getHelper('question');
        $question = new Question('Por favor, digite a sua senha deste usuário para confirmar: ');
        $question->setHidden(true);
        $question->setHiddenFallback(false);

        $password = $helper->ask($input, $output, $question);

        if ($password === null || $password === '') {
            $io->error('Nenhuma senha fornecida. Operação cancelada.');
            return false;
        }

        if (!$this->passwordHasher->isPasswordValid($user, $password)) {
            $io->error('Senha incorreta. Operação cancelada.');
            return false;
        }

        return true;
    }
}