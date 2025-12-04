<?php

namespace App\Bundles\PaymentBundle\Command;

use App\Bundles\PaymentBundle\Command\Registry\StripeSetupRegistry;
use App\Console\Navigation\ConsoleBackSignal;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Stripe Setup - Assistente Interativo e Acesso Direto aos Módulos
 *
 * Este comando permite gerenciar recursos do Stripe (produtos, preços e entitlements)
 * de forma interativa ou direta.
 *
 * 🔹 Modo interativo (entra em um loop de menu):
 * php bin/console stripe:setup
 * 
 * 🔹 Modo direto (executa um módulo específico e sai):
 * php bin/console stripe:setup stripe_product
 * php bin/console stripe:setup stripe_price
 * php bin/console stripe:setup stripe_entitlement
 *
 * Cada módulo é identificado pelo nome retornado em `getModuleName()`.
 * Ideal para automações ou acesso rápido a tarefas específicas.
 */

#[AsCommand(
    name: 'stripe:setup',
    description: 'Assistente interativo para gerenciar recursos do Stripe (produtos, preços e entitlements).'
)]
class StripeSetupCommand extends Command
{
    public const PULL = 'pull';
    public const PUSH = 'push';
    public const BACK = 'back';
    
    public function __construct(private readonly StripeSetupRegistry $registry)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                'module',
                InputArgument::OPTIONAL,
                'Nome do módulo (ex: stripe_product, stripe_price, stripe_entitlement)'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('🧭 Stripe Setup - Gerenciador Interativo');

        $modules = $this->registry->getModules();
        if (empty($modules)) {
            $io->error('Nenhum módulo de configuração do Stripe registrado.');
            return Command::FAILURE;
        }

        // -----------------------------------------------------------------
        // MODO DIRETO (Argumento fornecido)
        // Executa um módulo específico e sai.
        // -----------------------------------------------------------------
        $requestedModule = $input->getArgument('module');
        if ($requestedModule) {
            $selectedModule = $this->findModuleByName($modules, $requestedModule);
            if (!$selectedModule) {
                $io->error(sprintf('Módulo "%s" não encontrado.', $requestedModule));
                $io->writeln('Módulos disponíveis:');
                foreach ($modules as $m) {
                    $io->writeln(sprintf('- %s', $m->getModuleName()));
                }
                return Command::FAILURE;
            }

            $io->section(sprintf('🔧 Executando módulo direto: %s', $selectedModule->getLabel()));
            try {
                $selectedModule->execute($this, $io, $input, $output);
                $io->success('✅ Operação concluída.');
            } catch (\RuntimeException $e) {
                if ($e->getMessage() === 'CANCEL') {
                    $io->note('Operação cancelada.');
                    return Command::SUCCESS;
                }
                throw $e;
            }

            return Command::SUCCESS;
        }

        // -----------------------------------------------------------------
        // MODO INTERATIVO (Loop de Menu)
        // Nenhum argumento fornecido, entra no assistente.
        // -----------------------------------------------------------------

        // Mapeia a string de escolha ao objeto do módulo
        $moduleMap = [];
        foreach ($modules as $module) {
            $choiceLabel = sprintf('%s (%s)', $module->getLabel(), $module->getModuleName());
            $moduleMap[$choiceLabel] = $module;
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
                $selectedModule->execute($this, $io, $input, $output);
                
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
     * @param StripeSetupModuleInterface[] $modules
     * @param string $name
     */
    private function findModuleByName(array $modules, string $name): ?StripeSetupModuleInterface
    {
        foreach ($modules as $module) {
            if ($module->getModuleName() === $name) {
                return $module;
            }
        }
        return null;
    }
}