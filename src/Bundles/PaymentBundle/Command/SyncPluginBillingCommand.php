<?php

namespace App\Bundles\PaymentBundle\Command;

use App\Bundles\Core\Repository\Platform\PluginInstallationRepository;
use App\Bundles\Core\Repository\Workspace\WorkspaceProfileRepository;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\InvoiceService;
use App\Command\Cron\CronCommandInterface;
use App\Entity\Subscription;
use App\Repository\SubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AsCommand(
    name: 'urbyn:billing:sync-plugins',
    description: 'Sincroniza custos de plugins ativos com a fatura da Stripe antes do fechamento.'
)]
#[AutoconfigureTag('app.cron_command')]
class SyncPluginBillingCommand extends Command implements CronCommandInterface
{
    public function __construct(
        private readonly SubscriptionRepository $subscriptionRepo,
        private readonly PluginInstallationRepository $pluginRepo,
        private readonly WorkspaceProfileRepository $profileRepo,
        private readonly InvoiceService $invoiceService,
        private readonly EntityManagerInterface $em
    ) {
        parent::__construct();
    }

    public function getCronExpression(): string { return '0 2 * * *'; } // Roda às 02:00 diariamente

    public function getCronDescription(): string
    {
        return 'Sincroniza custos de plugins ativos com a fatura da Stripe antes do fechamento.';
    }

    public function getCronImportance(): string
    {
        return 'CRÍTICA'; // Essencial para não perder cobranças de plugins
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $targetDate = (new \DateTimeImmutable())->modify('+2 days');

        // Busca assinaturas que vencem em breve
        /** @var Subscription[] $subscriptions */
        $subscriptions = $this->subscriptionRepo->findExpiringBetween(new \DateTimeImmutable(), $targetDate);
        if (empty($subscriptions)) {
            $io->info('Nenhuma assinatura próxima do vencimento encontrada. Nada a sincronizar.');
            return Command::SUCCESS;
        }

        foreach ($subscriptions as $sub) {
            $user = $sub->getUser();
            $customerStripeId = $user->getStripeExternalId()?->getIdentifier();
            if (!$customerStripeId) {
                $io->warning(sprintf('Usuário ID %d não possui Stripe Customer ID. Pulando cobrança de plugins.', $user->getId()));
                continue;
            }
            $workspaceProfile = $this->profileRepo->findOneBy(['user' => $user]);
            if (!$workspaceProfile) {
                $io->warning(sprintf('Perfil de workspace não encontrado para usuário ID %d. Pulando cobrança de plugins.', $user->getId()));
                continue;
            }

            $installations = $this->pluginRepo->findActiveForProfile($workspaceProfile);
            $processedAny = false;
            foreach ($installations as $installation) {

                // Verificação de Segurança: Já foi cobrado neste ciclo?
                // Se o lastPaymentAt for MAIOR ou IGUAL ao início do período atual, 
                // significa que já sincronizamos este plugin para a fatura que vai fechar.
                if ($installation->getLastPaymentAt() && $installation->getLastPaymentAt() >= $sub->getCurrentPeriodStart()) {
                    continue; 
                }

                // Verificamos se há valor devido (mínimo 1 centavo)
                if ($installation->hasDue()) {
                    $amountInCents = $installation->getEstimatedDueInCents($sub->getCurrentPeriodEnd());
                    $pluginName = $installation->getPluginKernelSync()->getName();
                    
                    // Criamos a descrição detalhada para o Stripe
                    $startDate = $installation->getLastPaymentAt() ?? $installation->getInstalledAt();
                    $description = sprintf(
                        'Assinatura plugin "%s" (%s a %s)',
                        $pluginName,
                        $startDate->format('d/m/Y'),
                        $sub->getCurrentPeriodEnd()->format('d/m/Y')
                    );

                    $success = $this->invoiceService->addInvoiceItem(
                        $customerStripeId, // ID do Customer
                        $amountInCents,
                        $description
                    );

                    if ($success) {
                        // Atualizamos o marco zero para o próximo ciclo
                        $installation->setLastPaymentAt(new \DateTimeImmutable());
                        $processedAny = true;
                    }
                }
            }

            // Salvamos o progresso DESTE usuário antes de ir para o próximo
            // Assim, se o script morrer no meio, o que já foi cobrado está salvo.
            if ($processedAny) {
                $this->em->flush(); 
            }
        }

        return Command::SUCCESS;
    }
}