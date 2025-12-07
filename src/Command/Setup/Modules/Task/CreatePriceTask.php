<?php

namespace App\Command\Setup\Modules\Task;

use App\Bundles\PaymentBundle\Entity\Price;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeProductService;
use App\Exception\UserFacingException;
use App\Helper\Console\ChoiceStringHelper;
use App\Bundles\PaymentBundle\Entity\Product as LocalProduct;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use App\Bundles\PaymentBundle\Enum\UsageType;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\PriceSyncService;
use App\Console\Navigation\ConsoleBackSignal;
use App\Entity\UserConsole;
use App\Service\UserConsoleLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

final class CreatePriceTask
{
    public function __construct(
        private readonly PriceSyncService $syncService,
        private readonly StripeProductService $productService,
        private readonly EntityManagerInterface $em,
        private readonly UserConsoleLogger $logger
    ) {}

    /**
     * Permite ao usuário selecionar um produto local.
     * * @return LocalProduct|null Retorna o objeto LocalProduct ou null se cancelado.
     */
    private function getProductSelection(
        SymfonyStyle $io, 
        InputInterface $input, 
        OutputInterface $output, 
        HelperInterface $helper
    ): ?LocalProduct {
        $localProducts = $this->productService->listLocalProducts();
        
        if (empty($localProducts)) {
            $io->warning('Nenhum produto local encontrado. Crie um produto primeiro.');
            return null;
        }

        // Adicionar nota informativa dizendo que o produto ja deve existir no local e no Stripe
        $io->note('O produto deve existir tanto localmente quanto no Stripe. Caso contrário, crie e sincronize o produto primeiro.');

        $choices = [];
        $productMap = [];
        
        /** @var LocalProduct $product */
        foreach ($localProducts as $product) {
            $label = sprintf(
                "%s (ID: %d, Stripe: %s)",
                $product->getName(),
                $product->getId(),
                $product->getStripeId() ?? 'N/A'
            );
            $choices[$product->getId()] = $label; // Usamos o ID local como chave temporária
            $productMap[$label] = $product;      // Mapeamos o rótulo para o objeto
        }
        
        // Adicionamos as opções especiais ao final
        $choices['cancel'] = '⬅️  Voltar/Cancelar';
        
        $labels = array_values($choices);

        $question = new ChoiceQuestion(
            'Escolha o Produto local a ser associado:',
            $labels,
            $labels[0] // Padrão é o primeiro produto local
        );
        
        $selectedLabel = $helper->ask($input, $output, $question);
        if ($selectedLabel === '⬅️  Voltar/Cancelar') {
            throw new ConsoleBackSignal();
        }

        // Retorna o objeto LocalProduct completo
        return $productMap[$selectedLabel];
    }

    /**
     * Pede o valor ao usuário em formato decimal (Reais) e retorna o valor em centavos (int).
     */
    private function askForAmountInReals(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): ?int {
        // Loop para garantir que o valor seja válido e confirmado
        while (true) {
            $amountString = $helper->ask(
                $input,
                $output,
                new Question('Informe o valor em Reais (ex: 10,00 ou 10.50): ')
            );

            // Substitui vírgula por ponto para garantir formatação decimal padrão do PHP
            $amountString = str_replace(',', '.', $amountString);
            
            // Tenta converter para float
            $amountFloat = filter_var($amountString, FILTER_VALIDATE_FLOAT);

            if ($amountFloat === false || $amountFloat <= 0) {
                $io->warning('Valor inválido. Por favor, insira um número positivo (ex: 10.00).');
                continue;
            }

            // Converte o valor de Reais (Float) para Centavos (Int)
            $amountInCents = (int) round($amountFloat * 100);
            $amountFormatted = number_format($amountFloat, 2, ',', '.');
            
            // Confirmação do valor
            $confirmQuestion = new ChoiceQuestion(
                sprintf('O valor digitado foi R$ %s. Confirmado (convertido para %d centavos)?', $amountFormatted, $amountInCents),
                ['Sim', 'Não'],
                0 // Padrão é Sim
            );
            $confirmChoice = $helper->ask($input, $output, $confirmQuestion);

            if ($confirmChoice === 'Sim') {
                return $amountInCents;
            }

            // Se a resposta for 'Não', o loop continua para que o usuário insira novamente
            $io->note('Valor redefinido. Tente novamente.');
        }
    }

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper,
        UserConsole $userConsole
    ): void {
        $io->newLine();
        $io->section('🆕 Criar novo preço (Local)');

        while (true) {
            try {

                // Seleção do Produto
                $product = $this->getProductSelection($io, $input, $output, $helper);
                if (!$product) {
                    $io->warning('Nenhum produto selecionado. Operação cancelada.');
                    return;
                }

                // Valor
                $amount = $this->askForAmountInReals($io, $input, $output, $helper);
                if ($amount === null) {
                    $io->note('Operação cancelada.');
                    return;
                }

                // Moeda
                $currency = $helper->ask(
                    $input,
                    $output,
                    new Question('Moeda (padrão: brl): ', 'brl')
                );

                // Tipo de cobrança
                $typeQuestion = new ChoiceQuestion(
                    'Qual o tipo de cobrança?',
                    ['Recorrente (mensal, anual...)', 'Pagamento Único'],
                    0
                );
                $type = $helper->ask($input, $output, $typeQuestion);

                // Montagem dos dados do preço
                $price = new Price();
                $price->setProduct($product)
                        ->setUnitAmount($amount)
                        ->setCurrency($currency)
                        ->setActive(true);

                // Intervalo de recorrência
                if ($type === 'Recorrente (mensal, anual...)') {
                    $intervalQuestion = new ChoiceQuestion(
                        'Intervalo de cobrança:',
                        ['mensal', 'anual', 'semanal', 'diário'],
                        0
                    );
                    $intervalChoice = $helper->ask($input, $output, $intervalQuestion);
                    $intervalMap = [
                        'mensal'  => 'month',
                        'anual'   => 'year',
                        'semanal' => 'week',
                        'diário'  => 'day',
                    ];
                    $price->getRecurring()->setIntervalType($intervalMap[$intervalChoice] ?? 'month');
                    $recurringCount = $helper->ask(
                        $input,
                        $output,
                        new Question('Contagem de intervalos (padrão: 1): ', '1')
                    );
                    $price->getRecurring()->setIntervalCount((int)$recurringCount);
                    $price->getRecurring()->setUsageType(UsageType::LICENSED);
                }

                // Nickname
                $nickname = $helper->ask(
                    $input,
                    $output,
                    new Question('Apelido (nickname) para identificar o preço (opcional): ')
                );
                if ($nickname) {
                    $price->setNickname($nickname);
                }

                // Criação do preço local
                $this->em->persist($price);

                // Marcar o produto como conflito para forçar revisão
                $newStatus = $product->getSyncStatus() === SyncStatus::LOCAL_ONLY
                    ? SyncStatus::LOCAL_ONLY
                    : SyncStatus::CONFLICT;
                $product->setSyncStatus($newStatus);
                $this->em->persist($product);
                $this->em->flush();

                $io->success(sprintf(
                    'Preço criado com sucesso! ID: %s | Produto: %s',
                    $price->getId(),
                    $product->getName()
                ));

                // LOG DE CRIAÇÃO LOCAL BEM-SUCEDIDA
                $this->logger->log(
                    $userConsole,
                    'PRICE_CREATED_LOCAL',
                    sprintf('Novo Preço criado localmente. ID: %s, Produto: %s, Valor: R$ %.2f', 
                        $price->getId() ?? 'N/A', 
                        $product->getName(),
                        $price->getUnitAmount() / 100
                    )
                );

                // Pergunta se o usuário deseja sincronizar com o Stripe agora
                if ($io->confirm('Deseja sincronizar este preço com o Stripe agora?', true)) {
                    $io->text('Sincronização com o Stripe iniciada...');
                    try {
                        $this->syncService->push($price);
                        $io->success('Preço sincronizado com o Stripe com sucesso!');

                        // LOG DE SINCRONIZAÇÃO BEM-SUCEDIDA
                        $this->logger->log(
                            $userConsole,
                            'PRICE_STRIPE_PUSH_SUCCESS',
                            sprintf('Preço ID %s sincronizado com Stripe ID: %s', 
                                $price->getId() ?? 'N/A', 
                                $price->getStripeId()
                            )
                        );
                    } catch (\Exception $e) {
                        $io->error('Erro ao sincronizar com o Stripe: ' . $e->getMessage());

                        // LOG DE FALHA NA SINCRONIZAÇÃO
                        $this->logger->log(
                            $userConsole,
                            'PRICE_STRIPE_PUSH_FAILURE',
                            sprintf('Falha ao sincronizar Preço ID %s com Stripe. Erro: %s', 
                                $price->getId() ?? 'N/A', 
                                $e->getMessage()
                            )
                        );
                    }
                } else {
                    $io->note('Você pode sincronizar este preço com o Stripe mais tarde.');
                    // LOG DE SINCRONIZAÇÃO IGNORADA
                    $this->logger->log(
                        $userConsole,
                        'PRICE_STRIPE_PUSH_SKIPPED',
                        sprintf('Sincronização do Preço ID %s com o Stripe ignorada pelo usuário.', $price->getId() ?? 'N/A')
                    );
                }

                return;
            } catch (ConsoleBackSignal $e) {
                $io->note('<< Operação cancelada pelo usuário.');
                // LOG DE CANCELAMENTO PELO USUÁRIO
                $this->logger->log(
                    $userConsole,
                    'PRICE_CREATION_CANCELLED',
                    'Criação de Preço cancelada via ConsoleBackSignal.'
                );
                return;
            } catch (UserFacingException $e) {
                $io->error($e->getMessage());
                if (!$this->askTryAgain($input, $output, $helper)) {
                    $io->note('Operação cancelada.');
                    // LOG DE CANCELAMENTO APÓS ERRO DE VALIDAÇÃO
                    $this->logger->log(
                        $userConsole,
                        'PRICE_CREATION_FAILURE_CANCELLED',
                        sprintf('Criação de Preço cancelada após erro de validação: %s', $e->getMessage())
                    );
                    return;
                }
            } catch (\Throwable $e) {
                $io->error('Erro inesperado: ' . $e->getMessage());
                if (!$this->askTryAgain($input, $output, $helper)) {
                    $io->note('Operação cancelada.');
                    // LOG DE CANCELAMENTO APÓS ERRO INESPERADO
                    $this->logger->log(
                        $userConsole,
                        'PRICE_CREATION_FATAL_FAILURE',
                        sprintf('Criação de Preço cancelada após erro fatal. Erro: %s', $e->getMessage())
                    );
                    return;
                }
            }
        }
    }

    private function askTryAgain(
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): bool {
        $key = ChoiceStringHelper::ask(
            $helper,
            $input,
            $output,
            'Você deseja tentar novamente?',
            [
                '0' => '🔁 Tentar novamente',
                '1' => '❌ Cancelar',
            ],
            '0'
        );

        return $key === '0';
    }
}
