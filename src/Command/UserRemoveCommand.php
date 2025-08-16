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
    name: 'user:remove',
    description: 'Removes a user by their email address.',
    aliases: ['app:user:remove']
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
            ->addArgument('email', InputArgument::REQUIRED, 'The email of the user to remove')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');

        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            $io->error(sprintf('User with email "%s" not found.', $email));
            return Command::FAILURE;
        }

        $io->note(sprintf('Found user "%s" with email "%s".', $user->getFirstName() ?: 'N/A', $user->getEmail()));

        if ($io->confirm('Are you sure you want to remove this user? This action cannot be undone.')) {
            try {
                $this->entityManager->remove($user);
                $this->entityManager->flush();
                $io->success(sprintf('User "%s" removed successfully.', $email));
            } catch (\Exception $e) {
                $io->error(sprintf('An error occurred while trying to remove the user: %s', $e->getMessage()));
                return Command::FAILURE;
            }
        } else {
            $io->info('User removal cancelled.');
        }

        return Command::SUCCESS;
    }
}
