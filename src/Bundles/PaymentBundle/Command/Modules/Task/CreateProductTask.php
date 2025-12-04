<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Task;

use App\Console\Navigation\ConsoleBackSignal;
use App\Bundles\PaymentBundle\Entity\Product as LocalProduct;
use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ProductSyncService;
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
        private readonly EntityManagerInterface $em
    ) {}

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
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

                // Pergunta se o usuário deseja sincronizar com o Stripe agora
                if ($io->confirm('Deseja sincronizar este produto com o Stripe agora?', true)) {
                    $io->text('Sincronização com o Stripe iniciada...');
                    try {
                        $this->syncService->push($product);
                        $io->success('Produto sincronizado com o Stripe com sucesso!');
                    } catch (\Exception $e) {
                        $io->error('Erro ao sincronizar com o Stripe: ' . $e->getMessage());
                    }
                } else {
                    $io->note('Você pode sincronizar este produto com o Stripe mais tarde.');
                }

                return;

            } catch (UserFacingException $e) {
                $io->error($e->getMessage());
                if (!$this->askTryAgain($input, $output, $helper)) {
                    $io->warning('Operação cancelada.');
                    return;
                }

            } catch (ConsoleBackSignal) {
                $io->note('<< Voltou.');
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
