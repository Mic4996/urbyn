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
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:user:demote-super-admin',
    description: 'Remove a role ROLE_SUPER_ADMIN de um usuário existente, exigindo confirmação de senha.',
    aliases: ['app:demote-super-admin']
)]
class DemoteUserFromSuperAdminCommand extends Command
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
            ->addArgument('email', InputArgument::REQUIRED, 'O e-mail do usuário a ter a role ROLE_SUPER_ADMIN removida.')
            ->setHelp('Este comando remove a role ROLE_SUPER_ADMIN de um usuário existente. Ele solicitará a senha do usuário para confirmar a operação, garantindo que a ação seja intencional e segura.');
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

        // Verifica se o usuário possui a role ROLE_SUPER_ADMIN antes de tentar remover
        if (!$user->hasRole(UserRole::SUPER_ADMIN->value)) {
            $io->warning(sprintf('Usuário "%s" não possui a role ROLE_SUPER_ADMIN.', $email));
            return Command::SUCCESS;
        }

        $io->note('Para remover a role SUPER_ADMIN do usuário, precisamos confirmar a sua identidade.');

        // Solicita a senha do usuário
        $helper = $this->getHelper('question');
        $question = new Question('Por favor, digite a senha do usuário para confirmar: ');
        $question->setHidden(true);
        $question->setHiddenFallback(false);

        $password = $helper->ask($input, $output, $question);

        if ($password === null || $password === '') {
            $io->error('Nenhuma senha fornecida. Operação cancelada.');
            return Command::FAILURE;
        }

        // Verifica a senha
        if (!$this->passwordHasher->isPasswordValid($user, $password)) {
            $io->error('Senha incorreta. Operação cancelada.');
            return Command::FAILURE;
        }

        // Se a senha estiver correta, remove a role
        $user->removeRole(UserRole::SUPER_ADMIN->value); // Usa o método removeRole()
        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Role ROLE_SUPER_ADMIN removida do usuário "%s" com sucesso!', $email));

        return Command::SUCCESS;
    }
}
