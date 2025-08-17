<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:user:remove',
    description: 'Remove um usuário pelo seu endereço de e-mail.',
    aliases: ['user:delete', 'user:remove']
)]
class UserRemoveCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'O e-mail do usuário a ser removido')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');

        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            $io->error(sprintf('Usuário com o e-mail "%s" não encontrado.', $email));
            return Command::FAILURE;
        }

        $io->note(sprintf('Usuário "%s" com o e-mail "%s" encontrado.', $user->getFirstName() ?: 'N/A', $user->getEmail()));

        if ($io->confirm('Tem certeza que deseja remover este usuário? Esta ação não pode ser desfeita.')) {
            try {
                $this->entityManager->remove($user);
                $this->entityManager->flush();
                $io->success(sprintf('Usuário "%s" removido com sucesso.', $email));
            } catch (\Exception $e) {
                $io->error(sprintf('Ocorreu um erro ao tentar remover o usuário: %s', $e->getMessage()));
                return Command::FAILURE;
            }
        } else {
            $io->info('Remoção do usuário cancelada.');
        }

        return Command::SUCCESS;
    }
}