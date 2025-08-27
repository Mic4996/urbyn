<?php
// src/Command/AddTelegramChatCommand.php

namespace App\Command;

use App\Entity\User;
use App\Entity\ExternalId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:user:add-telegram-chat',
    description: 'Adiciona um provedor de chat do Telegram a um usuário existente, usando o ExternalId.',
)]
class AddTelegramChatCommand extends Command
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'O email do usuário para adicionar o provedor Telegram.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');
        
        // 1. Encontrar o usuário pelo email
        $userRepository = $this->entityManager->getRepository(User::class);
        $user = $userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            $io->error(sprintf('Usuário com o email "%s" não encontrado.', $email));
            return Command::FAILURE;
        }

        $io->title(sprintf('Adicionando provedor Telegram para: %s', $user->getEmail()));
        $io->text('Verificando provedores existentes...');

        // 2. Verificar se o provedor do Telegram já existe
        $existingProvider = null;
        // Agora, iteramos sobre a coleção 'externalIds'
        foreach ($user->getExternalIds() as $externalIdEntity) {
            if ($externalIdEntity->getProvider() === 'telegram_chat') {
                $existingProvider = $externalIdEntity;
                break;
            }
        }

        if ($existingProvider) {
            $io->note(sprintf('O usuário já possui um provedor Telegram. O Identifier atual é: %s', $existingProvider->getIdentifier()));
            return Command::SUCCESS;
        }

        // 3. Adicionar o novo ExternalId interativamente
        $io->section('Adicionar Novo Provedor Telegram');

        $helper = $this->getHelper('question');
        $question = new Question('Por favor, insira o Identifier do chat do Telegram: ');
        $identifier = $helper->ask($input, $output, $question);

        // Instanciando a nova entidade ExternalId com os valores corretos
        $externalIdEntity = new ExternalId('telegram_chat', $identifier);
        $externalIdEntity->setUser($user);

        $this->entityManager->persist($externalIdEntity);
        $this->entityManager->flush();

        $io->success('O provedor de chat do Telegram foi adicionado com sucesso!');

        return Command::SUCCESS;
    }
}
