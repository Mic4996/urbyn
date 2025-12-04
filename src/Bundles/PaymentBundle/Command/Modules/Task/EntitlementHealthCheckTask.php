<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Task;

use App\Bundles\PaymentBundle\Command\Modules\Support\EntitlementTableRenderer;
use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Helper\QuestionHelper;

/**
 * Task para verificar a saúde e consistência dos Entitlements locais.
 * Identifica registros com status de falha, conflito ou inconsistência de sincronização.
 */
class EntitlementHealthCheckTask 
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EntitlementTableRenderer $renderer,
    ) {}

    public function run(SymfonyStyle $io, InputInterface $input, OutputInterface $output, QuestionHelper $helper): void
    {
        $io->newLine();
        $io->section('❤️  Executando Teste de Saúde de Entitlements');

        $problematic = $this->getProblematicEntitlements();
        $totalProblems = count($problematic);

        if ($totalProblems === 0) {
            $io->success('Nenhum Entitlement inconsistente, falho ou em conflito encontrado. A sincronização está saudável.');
            return;
        }

        $io->error(sprintf('⚠️  Foram encontrados %d Entitlements que requerem atenção.', $totalProblems));

        // Usa o renderer aprimorado para exibir os detalhes dos problemas
        $this->renderer->render($output, $problematic);

        $io->note('Itens em LOCAL_ONLY podem ser resolvidos com a opção "4. Enviar (push) todos para o Stripe". Outras falhas/conflitos podem exigir atenção individual.');
    }

    /**
     * Busca Entitlements que se enquadram em critérios de problema ou ação pendente
     */
    private function getProblematicEntitlements(): array
    {
        $qb = $this->em->createQueryBuilder();
        $expr = $qb->expr();

        // Falhas Críticas ou Conflitos
        $groupA = $expr->in('e.syncStatus', ':errorStatuses');

        // Inconsistência de Dados (SYNCED mas sem ID do Stripe)
        $groupB = $expr->andX(
            $expr->eq('e.syncStatus', ':syncedStatus'),
            $expr->isNull('e.stripeId')
        );

        // Ação Pendente (LOCAL_ONLY)
        $groupC = $expr->eq('e.syncStatus', ':localOnlyStatus');

        // Combinação Final
        $finalCondition = $expr->orX($groupA, $groupB, $groupC);

        $qb->select('e')
            ->from(Entitlement::class, 'e')
            ->where($finalCondition)
            ->setParameter('errorStatuses', [
                SyncStatus::FAILED->value,
                SyncStatus::CONFLICT->value,
            ])
            ->setParameter('syncedStatus', SyncStatus::SYNCED->value)
            ->setParameter('localOnlyStatus', SyncStatus::LOCAL_ONLY->value);

        return $qb->getQuery()->getResult();
    }

}