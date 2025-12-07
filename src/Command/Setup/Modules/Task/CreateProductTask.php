<?php

namespace App\Command\Setup\Modules\Task;

use App\Console\Navigation\ConsoleBackSignal;
use App\Bundles\PaymentBundle\Entity\Product as LocalProduct;
use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ProductSyncService;
use App\Entity\UserConsole;
use App\Service\UserConsoleLogger;
use App\Exception\UserFacingException;
use App\Helper\Console\ChoiceStringHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;

final class CreateProductTask
{
    public function __construct(
        private readonly ProductSyncService $syncService,
        private readonly EntityManagerInterface $em,
        private readonly UserConsoleLogger $logger
    ) {}

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper,
        UserConsole $userConsole
    ): void {

        $io->newLine();
        $io->section('🆕 Criar novo produto (Local)');

        while (true) {
            try {

                // Nome
                $name = $this->askProductName($io, $input, $output, $helper);
                if ($name === null) {
                    $io->warning('Operação cancelada.');
                    return;
                }

                // Descrição
                $description = $this->askDescription($io);

                // Tipo
                $selectedType = $this->askPlanProfileType($io, $input, $output, $helper);

                $product = new LocalProduct(
                    name: $name,
                    metadata: ['profile_type' => $selectedType->value],
                    description: $description
                );

                // Criação do produto local
                $this->em->persist($product);
                $this->em->flush();

                $io->success(sprintf(
                    'Produto criado com sucesso: %s (%s) — tipo de perfil: %s',
                    $product->getName(),
                    $product->getId(),
                    strtoupper($selectedType->value)
                ));

                // LOG DE CRIAÇÃO LOCAL BEM-SUCEDIDA
                $this->logger->log(
                    $userConsole,
                    'PRODUCT_CREATED_LOCAL',
                    sprintf('Novo Produto criado localmente. ID: %s, Nome: %s, Tipo: %s', 
                        $product->getId() ?? 'N/A', 
                        $product->getName(),
                        $selectedType->value
                    )
                );

                // Pergunta se o usuário deseja sincronizar com o Stripe agora
                if ($io->confirm('Deseja sincronizar este produto com o Stripe agora?', true)) {
                    $io->text('Sincronização com o Stripe iniciada...');
                    try {
                        $this->syncService->push($product);
                        $io->success('Produto sincronizado com o Stripe com sucesso!');

                        // LOG DE SINCRONIZAÇÃO BEM-SUCEDIDA
                        $this->logger->log(
                            $userConsole,
                            'PRODUCT_STRIPE_PUSH_SUCCESS',
                            sprintf('Produto ID %s sincronizado com Stripe ID: %s', 
                                $product->getId() ?? 'N/A', 
                                $product->getStripeId()
                            )
                        );
                    } catch (\Exception $e) {
                        $io->error('Erro ao sincronizar com o Stripe: ' . $e->getMessage());

                        // LOG DE FALHA NA SINCRONIZAÇÃO
                        $this->logger->log(
                            $userConsole,
                            'PRODUCT_STRIPE_PUSH_FAILURE',
                            sprintf('Falha ao sincronizar Produto ID %s com Stripe. Erro: %s', 
                                $product->getId() ?? 'N/A', 
                                $e->getMessage()
                            )
                        );
                    }
                } else {
                    $io->note('Você pode sincronizar este produto com o Stripe mais tarde.');
                    // LOG DE SINCRONIZAÇÃO IGNORADA
                    $this->logger->log(
                        $userConsole,
                        'PRODUCT_STRIPE_PUSH_SKIPPED',
                        sprintf('Sincronização do Produto ID %s com o Stripe ignorada pelo usuário.', $product->getId() ?? 'N/A')
                    );
                }

                return;

            } catch (UserFacingException $e) {
                $io->error($e->getMessage());
                if (!$this->askTryAgain($input, $output, $helper)) {
                    $io->warning('Operação cancelada.');

                    // LOG DE CANCELAMENTO APÓS ERRO DE VALIDAÇÃO
                    $this->logger->log(
                        $userConsole,
                        'PRODUCT_CREATION_FAILURE_CANCELLED',
                        sprintf('Criação de Produto cancelada após erro de validação: %s', $e->getMessage())
                    );
                    return;
                }

            } catch (ConsoleBackSignal) {
                $io->note('<< Voltou.');
                // LOG DE CANCELAMENTO PELO USUÁRIO
                $this->logger->log(
                    $userConsole,
                    'PRODUCT_CREATION_CANCELLED',
                    'Criação de Produto cancelada via ConsoleBackSignal.'
                );
                return;
            }
        }
    }

    private function askProductName(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): ?string {

        while (true) {
            $name = $io->ask('Nome do produto (obrigatório)');

            if (!empty($name)) {
                return $name;
            }

            // Perguntar se deseja tentar novamente
            $tryAgain = $this->askTryAgain($input, $output, $helper);
            if (!$tryAgain) {
                return null;
            }
        }
    }

    private function askDescription(SymfonyStyle $io): ?string
    {
        return $io->ask('Descrição do produto (opcional)', null);
    }

    private function askPlanProfileType(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): PlanProfileType {

        $types = PlanProfileType::cases();

        // Chave → Enum
        $choices = [];
        foreach ($types as $t) {
            $choices[$t->value] = $t->getName();
        }

        $question = new ChoiceQuestion(
            'Selecione o tipo de perfil associado:',
            $choices,
            array_key_first($choices)
        );

        $selectedKey = $helper->ask($input, $output, $question);

        return PlanProfileType::from($selectedKey);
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
            ['0' => '🔁 Tentar novamente', '1' => '❌ Cancelar'],
            '0'
        );

        return $key === '0';
    }
}
