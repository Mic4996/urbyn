<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Task;

use App\Bundles\PaymentBundle\Command\Modules\Support\PriceTableRenderer;
use App\Bundles\PaymentBundle\Command\StripeSetupCommand;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripePriceService;
use App\Helper\Console\ChoiceStringHelper;
use App\Bundles\PaymentBundle\Entity\Price as LocalPrice;
use App\Bundles\PaymentBundle\Enum\SyncDirection;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\PriceSyncService;
use App\Console\Navigation\ConsoleBackSignal;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

final class SearchPriceTask
{
    public function __construct(
        private readonly PriceTableRenderer $priceTableRenderer,
        private readonly StripePriceService $priceService,
        private readonly PriceSyncService $syncService,
        private readonly EntityManagerInterface $em
    ) {}

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): void {
        $io->newLine();
        $io->section('🔍 Buscar / Gerenciar Preço (Local)');

        $identifier = $helper->ask(
            $input,
            $output,
            new Question('Digite o ID do preço (price_...) ou nickname: ')
        );

        if (empty($identifier)) {
            $io->warning('Nenhum valor informado. Cancelando busca.');
            return;
        }

        $price = $this->priceService->getPrice($identifier);
        if (!$price) {
            $io->error(sprintf('Nenhum preço encontrado para "%s".', $identifier));
            return;
        }

        while (true) {
            $io->section(sprintf('Gerenciando Preço: %s', $price->getId()));
            $this->priceTableRenderer->render($output, [$price]);
            $io->newLine();

            $key = ChoiceStringHelper::ask(
                $helper,
                $input,
                $output,
                'O que deseja fazer com o preço',
                [
                    'toggle_active' => $price->isActive() ? '❌ Desativar preço' : '✅ Ativar preço',
                    StripeSetupCommand::PULL => '⬇️  Importar (pull) do Stripe',
                    StripeSetupCommand::PUSH => '⬆️  Enviar (push) para o Stripe',
                    StripeSetupCommand::BACK => '⬅️  Voltar',
                ],
                StripeSetupCommand::BACK
            );

            if ($key === StripeSetupCommand::BACK) {
                $io->note('<< Voltou.');
                return;
            }

            match ($key) {
                StripeSetupCommand::PULL => $this->handlePull($price, $io),
                StripeSetupCommand::PUSH => $this->handlePush($price, $io),
                'toggle_active' => function() use ($io, &$price) {
                    $updated = $this->toggleActive($io, $price);
                    if (!$updated) {
                        $io->error('O preço não pôde ser atualizado. Saindo...');
                        return;
                    }
                    $price = $updated;
                    $io->success('Status do preço atualizado com sucesso!');
                },
                default => $io->warning('Opção inválida.'),
            };

          /*   if ($key === StripeSetupCommand::BACK) {
                $io->note('<< Voltou.');
                return;
            }

            if ($key === 'toggle_active') {
                $updated = $this->toggleActive($io, $price);
                if (!$updated) {
                    $io->error('O preço não pôde ser atualizado. Saindo...');
                    return;
                }
                $price = $updated;
                $io->success('Status do preço atualizado com sucesso!');
                continue;
            }

            $io->warning('Opção inválida.'); */
        }
    }
    private function toggleActive(SymfonyStyle $io, LocalPrice $price): ?LocalPrice
    {
        $confirm = $io->confirm(sprintf(
            'Tem certeza que deseja %s este preço?',
            $price->isActive() ? 'DESATIVAR' : 'ATIVAR'
        ), false);

        if (!$confirm) {
            $io->info('Ação cancelada pelo usuário.');
            return null;
        }

        $price->setActive(!$price->isActive());
        $price->setSyncStatus(SyncStatus::CONFLICT);
        $this->em->flush();
        $io->success(sprintf(
            'Status local atualizado para: %s. Execute o push para sincronizar.',
            $price->isActive() ? 'ATIVO' : 'INATIVO'
        ));

        return $price;
    }

    private function handlePull(LocalPrice $price, SymfonyStyle $io): void
    {
         try {
            if (!$price->getStripeId()) {
                $io->warning('Este preço não possui um ID do Stripe associado. Possívelmente só foi criado localmente.');
                return;
            }

            // Informa ao usuário que o pull sobrecreverá dados locais
            if ($io->confirm('O pull irá sobrescrever os dados locais deste preço. Deseja continuar?', true)) {
                $this->syncService->pull($price->getStripeId());
                $io->success('Importação do Stripe concluída com sucesso.');
            } else {
                $io->note('Operação de pull cancelada pelo usuário.');
            }
        } catch (\Exception $e) {
            $io->error('Erro ao importar do Stripe: ' . $e->getMessage());
        }
    }

    private function handlePush(LocalPrice $price, SymfonyStyle $io): void
    {
        if (!$price->needsSync()) {
            $io->warning('Este preço não precisa ser sincronizado no momento.');
            return;
        }
        
        try {
            if($price->getLastSyncDirection() === SyncDirection::PUSH && $price->isSynced()) {
                $io->warning('Este preço já foi enviado ao Stripe e está sincronizado.');
                return;
            }

            // Informa ao usuário que o push atualizará o Stripe
            if ($io->confirm('O push irá atualizar os dados deste preço no Stripe. Deseja continuar?', true)) {
                $this->syncService->push($price);
                $io->success('Exportação para o Stripe concluída com sucesso.');
            } else {
                $io->note('Operação de push cancelada pelo usuário.');
            }

        } catch (\Exception $e) {
            $io->error('Erro ao exportar para o Stripe: ' . $e->getMessage());
        }
    }
}
