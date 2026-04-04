<?php

namespace App\Bundles\PaymentBundle\Command;

use App\Bundles\Core\Repository\Platform\PluginInstallationRepository;
use App\Bundles\Core\Repository\Workspace\WorkspaceProfileRepository;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\InvoiceService;
use App\Command\Cron\CronCommandInterface;
use App\Entity\Subscription;
use App\Repository\SubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Target;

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
        private readonly EntityManagerInterface $em,
        #[Target('monolog.logger.cron')]
        private readonly LoggerInterface $cronLogger
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Executa o comando sem persistir dados ou cobrar no Stripe.');
    }

    public function getCronExpression(): string { return '0 2 * * *'; }

    public function getCronDescription(): string
    {
        return 'Sincroniza custos de plugins ativos com a fatura da Stripe antes do fechamento.';
    }

    public function getCronImportance(): string { return 'CRÍTICA'; }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = $input->getOption('dry-run');
        
        if ($dryRun) {
            $io->note('MODO DRY-RUN ATIVADO: Nenhuma alteração será feita.');
        }

        $targetDate = (new \DateTimeImmutable())->modify('+2 days');

        /** @var Subscription[] $subscriptions */
        $subscriptions = $this->subscriptionRepo->findExpiringBetween(new \DateTimeImmutable(), $targetDate);
        
        if (empty($subscriptions)) {
            $io->info('Nenhuma assinatura próxima do vencimento encontrada.');
            return Command::SUCCESS;
        }

        foreach ($subscriptions as $sub) {
            $user = $sub->getUser();
            $customerStripeId = $user->getStripeExternalId()?->getIdentifier();
            
            if (!$customerStripeId) {
                $io->warning(sprintf('Usuário %d sem Stripe ID.', $user->getId()));
                continue;
            }

            $workspaceProfile = $this->profileRepo->findOneBy(['user' => $user]);
            if (!$workspaceProfile) continue;

            $installations = $this->pluginRepo->findActiveForProfile($workspaceProfile);
            $processedAny = false;

            foreach ($installations as $installation) {
                // Trava de Ciclo
                if ($installation->getLastPaymentAt() && $installation->getLastPaymentAt() >= $sub->getCurrentPeriodStart()) {
                    continue; 
                }

                if ($installation->hasDue()) {
                    $amountInCents = $installation->getEstimatedDueInCents($sub->getCurrentPeriodEnd());
                    $pluginName = $installation->getPluginKernelSync()->getName();
                    
                    $startDate = $installation->getLastPaymentAt() ?? $installation->getInstalledAt();
                    $description = sprintf(
                        'Assinatura plugin "%s" (%s a %s)',
                        $pluginName,
                        $startDate->format('d/m/Y'),
                        $sub->getCurrentPeriodEnd()->format('d/m/Y')
                    );

                    if ($dryRun) {
                        $io->writeln(sprintf(
                            ' <info>[DRY-RUN]</info> Cobraria <comment>%d cents</comment> de <info>%s</info> | %s',
                            $amountInCents,
                            $customerStripeId,
                            $description
                        ));
                        $processedAny = true;
                    } else {
                        $success = $this->invoiceService->addInvoiceItem($customerStripeId, $amountInCents, $description);

                        if ($success) {
                            $installation->setLastPaymentAt(new \DateTimeImmutable());
                            $this->cronLogger->info(sprintf(
                                '[Billing Sync] %d cents adicionados à fatura de %s (Plugin: %s)',
                                $amountInCents, $customerStripeId, $pluginName
                            ));
                            $processedAny = true;
                            $io->writeln(sprintf(' <info>[OK]</info> %s: %d cents adicionados.', $customerStripeId, $amountInCents));
                        }else{
                            $this->cronLogger->error(sprintf(
                                '[Billing Sync] FALHA ao adicionar item de fatura para %s. Valor: %d',
                                $customerStripeId, $amountInCents
                            ));
                        }
                    }
                }
            }

            if ($processedAny && !$dryRun) {
                $this->em->flush(); 
            }
        }

        $io->success('Sincronização finalizada.');
        return Command::SUCCESS;
    }
}