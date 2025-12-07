<?php

namespace App\Command\Setup;

use App\Command\Setup\Modules\UserRoleProvisioningModule;
use App\Console\Navigation\ConsoleBackSignal;
use App\Entity\User;
use App\Entity\UserConsole;
use App\Enum\UserRole;
use App\Provider\AppProvider;
use App\Repository\UserConsoleRepository;
use App\Repository\UserRepository;
use App\Service\UserConsoleManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Urbyn Setup - Central de Comando Interativa
 */
#[AsCommand(
    name: 'urbyn:setup',
    description: 'Assistente interativo para gerenciar configurações e tarefas administrativas do Urbyn.'
)]
class SetupCommand extends Command
{
    public const PULL = 'pull';
    public const PUSH = 'push';
    public const BACK = 'back';
    
    public function __construct(
        private readonly SetupRegistry $registry,
        private readonly UserConsoleRepository $userConsoleRepository,
        private readonly UserRepository $userRepository,
        private readonly AppProvider $appProvider,
        private readonly UserConsoleManager $userConsoleManager,
        private readonly UserRoleProvisioningModule $userRoleModule
    ) {
        parent::__construct();
    }
    
    protected function configure(): void
    {
        $this
            ->addArgument(
                'userEmail',
                InputArgument::REQUIRED,
                'E-mail do usuario que gerencia modulos.'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Exemplo da alteração no título:
        $io = new SymfonyStyle($input, $output);
        $io->title('🧭 Urbyn Setup - Central de Comando');

        $modules = $this->registry->getModules();
        if (empty($modules)) {
            $io->error('Nenhum módulo registrado.');
            return Command::FAILURE;
        }

        $userEmail = $input->getArgument('userEmail');
        if (!filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
            $io->error('E-mail inválido!');
            return Command::FAILURE;
        }

        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => $userEmail]);
        if ($user === null) {
            $io->error('Usuário não encontrado!');
            return Command::FAILURE;
        }

        // O usuário DEVE ter uma Role de Admin (ex: ROLE_ADMIN ou ROLE_SUPER_ADMIN)
        if (!$user->hasRole(UserRole::ADMIN->value) && !$user->hasRole(UserRole::SUPER_ADMIN->value)) {
            $io->warning(sprintf('O usuário %s não possui permissão administrativa. Tentando provisionar Role...', $userEmail));
            
            // Tenta executar o módulo de provisionamento de Role
            try {
                // Passamos o email do usuário para o módulo não precisar perguntar novamente
                $this->userRoleModule->executeWithUserEmail($this, $io, $input, $output, $userEmail);
                
                // Após a execução, recarregamos o objeto User para verificar se a Role foi aplicada
                $user = $this->userRepository->findOneBy(['email' => $userEmail]);
                
                // Se o usuário ainda não tiver a Role de Admin após a execução do módulo, a operação falha
                if (!$user->hasRole(UserRole::ADMIN->value) && !$user->hasRole(UserRole::SUPER_ADMIN->value)) {
                    $io->error('Falha na atribuição de permissão administrativa. Acesso negado.');
                    return Command::FAILURE;
                }
                
                $io->success('Permissão administrativa concedida. Prosseguindo...');

            } catch (\Exception $e) {
                // Se houver qualquer falha ou cancelamento no módulo de Role
                $io->error(sprintf('Provisionamento de Role cancelado ou falhou: %s', $e->getMessage()));
                return Command::FAILURE;
            }
        }

        // BUSCA E PROVISIONAMENTO DA SENHA DE CONSOLE
        $userConsole = $this->userConsoleRepository->findOneBy(['user' => $user]);
        
        if ($userConsole === null) {
            $io->warning(sprintf('O usuário %s não possui uma Senha de Console registrada.', $userEmail));
            
            // FLUXO DE PROVISIONAMENTO SEGURO
            if (!($userConsole = $this->secureProvisioningFlow($io, $input, $output, $user))) {
                return Command::FAILURE; // Sai se o provisionamento falhar ou for cancelado
            }
        }

        // Mapeia a string de escolha ao objeto do módulo
        $moduleMap = [];
        foreach ($modules as $module) {
            $moduleMap[$module->getLabel()] = $module;
        }

        $choices = array_keys($moduleMap);
        $choices[] = 'Sair'; // Adiciona a opção de sair do loop

        $helper = $this->getHelper('question');
        $question = new ChoiceQuestion(
            'Selecione um módulo para executar:',
            $choices,
            0
        );
        $question->setErrorMessage('Opção inválida.');

        // Inicia o loop do menu principal
        while (true) {
            $io->section('Menu Principal');
            $choice = $helper->ask($input, $output, $question);

            if ($choice === 'Sair') {
                $io->note('Encerrando assistente.');
                break; // Quebra o loop while(true)
            }

            $selectedModule = $moduleMap[$choice] ?? null;
            if (!$selectedModule) {
                $io->warning('Opção inválida.');
                continue; // Volta ao início do loop
            }

            try {
                // O módulo executará sua própria lógica e sub-menus
                $selectedModule->execute($this, $io, $input, $output, $userConsole);
                
            } catch (ConsoleBackSignal $e) {
                // Se um módulo lançar ConsoleBackSignal, apenas voltamos ao menu principal
                $io->newLine();
                $io->note('<< Voltou.');
                continue; // Volta ao início do loop

            } catch (\RuntimeException $e) {
                // Se um módulo lançar 'CANCEL', apenas voltamos ao menu principal
                if ($e->getMessage() === 'CANCEL') {
                    $io->note('Operação cancelada. Retornando ao menu principal.');
                } 
                // Manter isso caso algum módulo use (embora 'CANCEL' seja o padrão)
                elseif ($e->getMessage() === 'EXIT_MENU') {
                    $io->note('Retornando ao menu principal.');
                } else {
                    // Se for outra exceção, lança novamente
                    throw $e;
                }
            }

            $io->newLine(1); // Adiciona um espaço antes de exibir o menu novamente
        }

        return Command::SUCCESS;
    }

    /**
     * Fluxo de segurança para provisionar a ConsolePassword pela primeira vez.
     */
    private function secureProvisioningFlow(SymfonyStyle $io, InputInterface $input, OutputInterface $output, User $user): ?UserConsole
    {
        $io->section('🔒 Autorização para Provisionamento Inicial');
        $helper = $this->getHelper('question');
        
        // SOLICITAR CHAVE DE HASH DA APLICAÇÃO (app.hash)
        $questionHash = new Question('Digite a Senha Privada da Aplicação para (app.hash) para autorizar: ');
        $questionHash->setHidden(true);
        $questionHash->setHiddenFallback(false);
        $password = $helper->ask($input, $output, $questionHash);

        if (!$this->userConsoleManager->isValid($this->appProvider->getAppHash(), $password)) {
            $io->error('Senha Privada da Aplicação (app.hash) inválida. O provisionamento da senha de console foi negado.');
            return null;
        }

        $io->success('Senha Privada da Aplicação (app.hash) verificada. Autorização concedida.');
        
        while (true) {
            $io->note('Agora, defina a Senha de Console para este usuário.');

            // SOLICITAÇÃO DA NOVA SENHA
            $questionPassword = new Question('Nova Senha de Console: ');
            $questionPassword->setHidden(true);
            $questionPassword->setHiddenFallback(false);
            $newPassword = $helper->ask($input, $output, $questionPassword);

            if (empty($newPassword)) {
                $io->note('Senha não definida. Provisionamento cancelado.');
                return null;
            }

            // SOLICITAÇÃO DA CONFIRMAÇÃO
            $questionConfirmation = new Question('Confirme a Nova Senha de Console: ');
            $questionConfirmation->setHidden(true);
            $questionConfirmation->setHiddenFallback(false);
            $confirmedPassword = $helper->ask($input, $output, $questionConfirmation);

            // VERIFICAÇÃO
            if ($newPassword === $confirmedPassword) {
                // Senhas OK, sai do loop para persistir
                break; 
            }

            // Senhas diferentes
            $io->error('As senhas não coincidem. Por favor, tente novamente ou cancele.');
            
            // Pergunta se deseja tentar novamente
            if (!$io->confirm('Deseja tentar definir a senha novamente?', true)) {
                $io->note('Operação cancelada pelo usuário.');
                return null;
            }
        }

        try {
            // Usa o novo serviço (ConsolePasswordManager) para criar e persistir
            $userConsole = $this->userConsoleManager->createPassword($user, $newPassword);
            $io->success(sprintf('Senha de Console registrada com sucesso para %s. Você pode prosseguir.', $user->getEmail()));
            return $userConsole;
        } catch (\Exception $e) {
            $io->error('Erro ao persistir a senha: ' . $e->getMessage());
            return null;
        }
    }
}