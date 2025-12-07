<?php

namespace App\Command\Setup\Modules;

use App\Command\Setup\AbstractSetupModule;
use App\Entity\ExternalId;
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
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('setup.module')]
class ManageTelegramChatModule extends AbstractSetupModule
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserConsoleLogger $logger,
        
        AppProvider $appProvider, 
        UserConsoleManager $userConsoleManager,
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $userConsoleManager);
    }

    public function getModuleName(): string
    {
        return 'manage_telegram_chat';
    }

    public function getLabel(): string
    {
        return 'Gerenciar Telegram Chat ID';
    }

    public function execute(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->title('💬 Gerenciar ID de Chat do Telegram');
        $helper = $command->getHelper('question');

        // Encontrar o usuário
        $email = $helper->ask($input, $output, new Question('E-mail do usuário para gerenciar o Telegram ID: '));
        
        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            $io->error(sprintf('Usuário com o email "%s" não encontrado.', $email));
            return;
        }

        $io->note(sprintf('Gerenciando provedor Telegram para: %s', $user->getEmail()));
        
        // Verificar o status atual
        $existingProvider = $this->findExistingProvider($user);
        $action = $this->promptAction($command, $io, $input, $output, $existingProvider);

        switch ($action) {
            case 'Adicionar':
                $this->addProvider($command, $io, $input, $output, $user, $existingProvider, $userConsole);
                break;
            case 'Remover':
                $this->removeProvider($command, $io, $input, $output, $user, $existingProvider, $userConsole);
                break;
            case 'Cancelar':
                $io->note('Operação cancelada.');
                break;
        }
    }
    
    private function findExistingProvider(User $user): ?ExternalId
    {
        /** @var ExternalId $externalIdEntity */
        foreach ($user->getExternalIds() as $externalIdEntity) {
            if ($externalIdEntity->getProvider() === ExternalId::PROVIDER_TELEGRAM_CHAT) {
                return $externalIdEntity;
            }
        }
        return null;
    }

    private function promptAction(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, ?ExternalId $provider): ?string
    {
        $helper = $command->getHelper('question');
        $options = ['Cancelar'];
        $default = 0;

        if ($provider !== null) {
            $io->note('O usuário já possui um ID do Telegram. ID: ' . $provider->getIdentifier());
            $options = array_merge(['Remover'], $options);
            $default = 0; // Padrão é Remover
        } else {
            $options = array_merge(['Adicionar'], $options);
            $default = 0; // Padrão é Adicionar
        }
        
        $question = new ChoiceQuestion('Qual ação você deseja realizar?', $options, $default);
        $question->setErrorMessage('Opção inválida: %s');

        return $helper->ask($input, $output, $question);
    }

    private function addProvider(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, User $user, ?ExternalId $existingProvider, UserConsole $userConsole): void
    {
        if ($existingProvider) {
            $io->warning(sprintf('O usuário já possui um provedor Telegram: %s. Use a opção "Remover" primeiro.', $existingProvider->getIdentifier()));
            return;
        }

        $io->section('Adicionar Novo Provedor Telegram');

        $helper = $command->getHelper('question');
        $question = new Question('Por favor, insira o Identifier do chat do Telegram (obrigatório): ');
        $identifier = $helper->ask($input, $output, $question);

        if (empty($identifier)) {
            $io->note('Identifier vazio. Operação cancelada.');
            return;
        }

        $externalIdEntity = new ExternalId(ExternalId::PROVIDER_TELEGRAM_CHAT, $identifier);
        $externalIdEntity->setUser($user);

        $this->entityManager->persist($externalIdEntity);
        $this->entityManager->flush();

        $io->success(sprintf('Provedor Telegram adicionado com sucesso: %s', $identifier));
        
        // LOG DE AUDITORIA: ADICIONADO
        $this->logger->log(
            $userConsole,
            'TELEGRAM_ID_ADDED',
            sprintf('ID do Telegram "%s" adicionado ao usuário ID %d (%s).', $identifier, $user->getId() ?? 0, $user->getEmail())
        );
    }

    private function removeProvider(Command $command, SymfonyStyle $io, InputInterface $input, OutputInterface $output, User $user, ?ExternalId $existingProvider, UserConsole $userConsole): void
    {
        if (!$existingProvider) {
            $io->warning('O usuário não possui um provedor Telegram para remover.');
            return;
        }
        
        $io->note(sprintf('Provedor Telegram atual: %s', $existingProvider->getIdentifier()));

        if (!$io->confirm('Tem certeza que deseja remover este provedor Telegram?', false)) {
            $io->note('Remoção cancelada.');
            return;
        }

        $identifier = $existingProvider->getIdentifier();
        $this->entityManager->remove($existingProvider);
        $this->entityManager->flush();

        $io->success(sprintf('Provedor Telegram "%s" removido com sucesso.', $identifier));
        
        // LOG DE AUDITORIA: REMOVIDO
        $this->logger->log(
            $userConsole,
            'TELEGRAM_ID_REMOVED',
            sprintf('ID do Telegram "%s" removido do usuário ID %d (%s).', $identifier, $user->getId() ?? 0, $user->getEmail())
        );
    }
}