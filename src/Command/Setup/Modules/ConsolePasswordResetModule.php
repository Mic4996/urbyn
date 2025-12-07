<?php

namespace App\Command\Setup\Modules;

use App\Command\Setup\AbstractSetupModule;
use App\Entity\UserConsole;
use App\Provider\AppProvider;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleLogger;
use App\Service\UserConsoleManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('setup.module')]
class ConsolePasswordResetModule extends AbstractSetupModule
{
    public function __construct(
        protected UserConsoleManager $userConsoleManager, 
        private UserConsoleLogger $logger,
        AppProvider $appProvider, 
        ConsolePasswordChecker $passwordChecker
    ) {
        parent::__construct($passwordChecker, $appProvider, $this->userConsoleManager); 
    }
    
    public function getModuleName(): string
    {
        return 'console_password_reset';
    }
    
    public function getLabel(): string
    {
        return 'Redefinir Senha de Console';
    }
    
    /**
     * Não exige a senha antiga, pois o comando SetupCommand já exige o login.
     */
    public function confirmPassword(Command $parentCommand, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole, UserConsoleLogger $logger): bool
    {
        return true; 
    }

    public function execute(Command $parentCommand, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void
    {
        $io->title('🔑 Redefinir Senha de Console');
        
        $helper = $parentCommand->getHelper('question');
        $user = $userConsole->getUser(); // Obtém a entidade User associada (necessária para o hashing)

        // --- LOOP DE CONFIRMAÇÃO DE SENHA ---
        while (true) {
            $io->note(sprintf('Definindo nova Senha de Console para o usuário %s.', $user->getEmail()));

            // SOLICITAÇÃO DA NOVA SENHA
            $questionPassword = new Question('Nova Senha de Console: ');
            $questionPassword->setHidden(true);
            $questionPassword->setHiddenFallback(false);
            $newPassword = $helper->ask($input, $output, $questionPassword);

            if (empty($newPassword)) {
                $io->note('Operação cancelada: Senha não definida.');
                return; // Sai do módulo
            }

            // SOLICITAÇÃO DA CONFIRMAÇÃO
            $questionConfirmation = new Question('Confirme a Nova Senha de Console: ');
            $questionConfirmation->setHidden(true);
            $questionConfirmation->setHiddenFallback(false);
            $confirmedPassword = $helper->ask($input, $output, $questionConfirmation);

            // VERIFICAÇÃO
            if ($newPassword === $confirmedPassword) {
                break; // Senhas OK
            }

            $io->error('As senhas não coincidem. Por favor, tente novamente ou cancele.');
            
            // Pergunta se deseja tentar novamente
            if (!$io->confirm('Deseja tentar definir a senha novamente?', true)) {
                $io->note('Redefinição cancelada pelo usuário.');
                // LOG DE CANCELAMENTO POR FALHA DE CONGRUÊNCIA
                $this->logger->log(
                    $userConsole,
                    'PASSWORD_RESET_CANCELLED',
                    sprintf('Redefinição de senha cancelada pelo usuário após senhas não coincidirem. Usuário: %s', $user->getEmail())
                );
                return;
            }
        }
        
        // --- Persistência e Log ---
        try {
            // Usa o novo método para atualizar a senha e registrar o log
            $this->userConsoleManager->updatePassword($userConsole, $user, $newPassword);
            $io->success('Senha de Console redefinida com sucesso.');
        } catch (\Exception $e) {
            $io->error('Erro ao redefinir a senha: ' . $e->getMessage());
            // LOG DE FALHA NA PERSISTÊNCIA
            $this->logger->log(
                $userConsole,
                'PASSWORD_RESET_FAILURE',
                sprintf('Falha fatal ao redefinir a senha. Erro: %s', $e->getMessage())
            );
        }
    }
}