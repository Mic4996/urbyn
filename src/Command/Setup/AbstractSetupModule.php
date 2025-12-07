<?php

namespace App\Command\Setup;

use App\Entity\UserConsole;
use App\Provider\AppProvider;
use App\Service\ConsolePasswordChecker;
use App\Service\UserConsoleLogger;
use App\Service\UserConsoleManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

abstract class AbstractSetupModule implements SetupModuleInterface
{
    public function __construct(
        protected ConsolePasswordChecker $passwordChecker,
        protected AppProvider $appProvider,
        protected UserConsoleManager $userConsoleManager
    ) {}
    
    // Deixa os métodos de interface getModuleName, getLabel e execute como abstract
    public function getModuleName(): string
    {
        throw new \Exception('O método getModuleName() deve ser implementado na classe concreta.');
    }

    public function getLabel(): string
    {
        throw new \Exception('O método getLabel() deve ser implementado na classe concreta.');
    }

    /**
     * Confirma a identidade do console utilizando a senha mestra da aplicação (app.hash).
     */
    protected function confirmAppHash(
        Command $command, 
        SymfonyStyle $io, 
        InputInterface $input, 
        OutputInterface $output,
        string $operationName = 'operação crítica' // Para melhor log e feedback
    ): bool {
        $helper = $command->getHelper('question');
        $io->note(sprintf('Esta %s exige a Senha Privada da Aplicação (app.hash) para autorização.', $operationName));
        
        // SOLICITAR CHAVE DE HASH DA APLICAÇÃO (app.hash)
        $questionHash = new Question('Digite a Senha Privada da Aplicação (app.hash) para autorizar: ');
        $questionHash->setHidden(true);
        $questionHash->setHiddenFallback(false);
        $password = $helper->ask($input, $output, $questionHash);

        if (!$this->userConsoleManager->isValid($this->appProvider->getAppHash(), $password)) {
            $io->error('Senha Privada da Aplicação (app.hash) inválida. Autorização negada.');
            return false;
        }

        return true;
    }

    abstract public function execute(Command $parentCommand, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole): void;

    // -----------------------------------------------------------------
    // MÉTODO FUNCIONAL DE CONFIRMAÇÃO DE SENHA COM LOOP
    // -----------------------------------------------------------------
    public function confirmPassword(Command $parentCommand, SymfonyStyle $io, InputInterface $input, OutputInterface $output, UserConsole $userConsole, UserConsoleLogger $logger): bool
    {
        /** @var QuestionHelper $helper */
        $helper = $parentCommand->getHelper('question');
        $maxAttempts = 3;
        
        // Verifica se a senha de console está configurada
        if (!$this->passwordChecker->configuredPassword()) {
             $io->note('A senha de console não está configurada. Acesso negado.');
             return false;
        }

        $io->note(sprintf('Esta operação requer a senha de console. Você tem %d tentativas.', $maxAttempts));
        
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            
            $question = new Question('Por favor, digite sua senha de console para confirmar: ');
            $question->setHidden(true);
            $question->setHiddenFallback(false);

            $password = $helper->ask($input, $output, $question);

            // Verifica se a senha foi fornecida
            if ($password === null || $password === '') {
                $io->error('Nenhuma senha fornecida. Operação cancelada.');
                return false;
            }

            // Verifica a senha usando o serviço
            if ($this->passwordChecker->check($password)) {
                $io->success('Autenticação de console bem-sucedida.');
                return true;
            }

            // Senha incorreta
            $remainingAttempts = $maxAttempts - $attempt;
            if ($remainingAttempts > 0) {
                $io->error(sprintf('Senha incorreta. Você tem mais %d tentativas.', $remainingAttempts));
                
                // Pergunta se deseja tentar novamente
                if (!$io->confirm('Deseja tentar novamente?', true)) {
                    $io->note('Operação cancelada pelo usuário.');
                    return false;
                }
            } else {
                $io->error('Senha incorreta. Limite de tentativas atingido. Operação cancelada.');
                $logger->log(
                    $userConsole,
                    'AUTH_FAILURE_ATTEMPTS', // Ação: Falha de autenticação por limite de tentativas
                    sprintf('Falha na confirmação de senha do console após %d tentativas no módulo: %s.', $maxAttempts, $parentCommand->getName())
                );
                return false;
            }
        }

        return false;
    }
}