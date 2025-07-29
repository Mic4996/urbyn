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
    name: 'app:user:promote-super-admin',
    description: 'Promove um usuário existente para a role ROLE_SUPER_ADMIN, exigindo confirmação de senha.',
    aliases: ['app:promote-super-admin']
)]
class PromoteUserToSuperAdminCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $passwordHasher // Injetar o hasher de senha
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'O e-mail do usuário a ser promovido.')
            ->setHelp('Este comando promove um usuário existente para a role ROLE_SUPER_ADMIN. Ele solicitará a senha do usuário para confirmar a operação, garantindo que a ação seja intencional e segura.');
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

        if(!$user->hasNativeAuth()) {
            $io->warning(sprintf('O usuário "%s" primeiro deve definir uma senha de acesso a conta.', $email));
            return Command::FAILURE;
        }

        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) { // Assumindo que você tem um método hasRole() na sua entidade User
            $io->warning(sprintf('Usuário "%s" já possui a role ROLE_SUPER_ADMIN.', $email));
            return Command::SUCCESS;
        }

        $io->note('Para promover o usuário a SUPER_ADMIN, precisamos confirmar a sua identidade.');

        // Solicita a senha do usuário
        $helper = $this->getHelper('question');
        $question = new Question('Por favor, digite a senha do usuário para confirmar: ');
        $question->setHidden(true); // Esconde a senha digitada
        $question->setHiddenFallback(false); // Permite fallback para não-oculto se o terminal não suportar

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

        // Se a senha estiver correta, adiciona a role
        $user->addRole(UserRole::SUPER_ADMIN);
        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Usuário "%s" promovido para ROLE_SUPER_ADMIN com sucesso!', $email));

        return Command::SUCCESS;
    }
}
