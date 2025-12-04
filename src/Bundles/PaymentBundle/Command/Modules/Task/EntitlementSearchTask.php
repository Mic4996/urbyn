<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Task;

use App\Bundles\PaymentBundle\Command\Modules\Support\EntitlementTableRenderer;
use App\Bundles\PaymentBundle\Command\StripeSetupCommand;
use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Enum\EntitlementType;
use App\Bundles\PaymentBundle\Enum\SyncDirection;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\EntitlementSyncService;
use App\Helper\Console\ChoiceStringHelper;
use App\Helper\Console\DynamicValueCollector;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Helper\HelperInterface; 
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;

class EntitlementSearchTask
{
    // Constantes legíveis
    private const TOGGLE_ACTIVE = 'toggle_active';
    private const EDIT_NAME = 'edit_name';
    private const EDIT_METADATA_TYPE = 'edit_metadata_type';
    private const EDIT_METADATA_VALUE = 'edit_metadata_value';

    public function __construct(
        private readonly EntitlementTableRenderer $renderer,
        private readonly EntitlementSyncService $syncService,
        private readonly EntityManagerInterface $em,
    ) {}

    private function handleToggleActive(Entitlement $ent, SymfonyStyle $io, ?\Stripe\Entitlements\Feature $remoteEnt): void
    {
        if ($remoteEnt && !$remoteEnt->active) {
            $io->warning('Este entitlement está inativo no Stripe e não pode ser reativado novamente.');
            if ($io->confirm('Deseja importar (pull) o status atual do Stripe para este entitlement agora?', true)) {
                try {
                    $this->syncService->pull($ent->getStripeId());
                    $io->success('Importação do Stripe concluída com sucesso.');
                } catch (\Exception $e) {
                    $io->error('Erro ao importar do Stripe: ' . $e->getMessage());
                }
            }
            return;
        }
        
        // Se estiver arquivado localmente, evita a reativação (Embora a UI já o impeça)
        if ($ent->isArchived() && !$ent->isActive()) {
             $io->warning('Este entitlement está arquivado e não pode ser reativado via toggle.');
             return;
        }

        $ent->setActive(!$ent->isActive());
        $ent->setSyncStatus(SyncStatus::CONFLICT);
        $this->em->flush();
        $io->success(sprintf(
            'Status atualizado para: %s. Execute o push para sincronizar.',
            $ent->isActive() ? 'ATIVO' : 'INATIVO'
        ));
    }

    private function handleEditName(Entitlement $ent, SymfonyStyle $io): void
    {
        $newName = $io->ask('Novo nome:', $ent->getName());
        if ($newName) {
            $ent->setName($newName);
            $ent->setSyncStatus(SyncStatus::CONFLICT);
            $this->em->flush();
            $io->success('Nome atualizado. Execute o push para sincronizar.');
        } else {
            $io->warning('Nome não informado. Nenhuma alteração salva.');
        }
    }

    private function handleEditType(Entitlement $ent, SymfonyStyle $io): void
    {
        $type = $io->choice(
            'Novo tipo:',
            array_map(fn($t) => $t->value, EntitlementType::cases()),
            $ent->getType()->value
        );
        $ent->setType(EntitlementType::from($type));
        $ent->setSyncStatus(SyncStatus::CONFLICT);
        $this->em->flush();
        $io->success('Tipo atualizado. Execute o push para sincronizar.');
    }

    private function handleEditValue(Entitlement $ent, SymfonyStyle $io): void
    {
        $newValues = DynamicValueCollector::collect($io, $ent->getValue() ?? []); 

        $ent->setValue($newValues);
        $ent->setSyncStatus(SyncStatus::CONFLICT);
        $this->em->flush();
        $io->success('Valor (Array) do Entitlement atualizado. Execute o push para sincronizar.');
    }
    
    private function handlePull(Entitlement $ent, SymfonyStyle $io): void
    {
         try {
            if (!$ent->getStripeId()) {
                $io->warning('Este entitlement não possui um ID do Stripe associado. Possívelmente só foi criado localmente.');
                return;
            }

            // Informa ao usuário que o pull sobrecreverá dados locais
            if ($io->confirm('O pull irá sobrescrever os dados locais deste entitlement. Deseja continuar?', true)) {
                $this->syncService->pull($ent->getStripeId());
                $io->success('Importação do Stripe concluída com sucesso.');
            } else {
                $io->note('Operação de pull cancelada pelo usuário.');
            }
        } catch (\Exception $e) {
            $io->error('Erro ao importar do Stripe: ' . $e->getMessage());
        }
    }

    private function handlePush(Entitlement $ent, SymfonyStyle $io, ?\Stripe\Entitlements\Feature $remoteEnt): void
    {
        if (!$ent->needsSync()) {
            $io->warning('Este entitlement não precisa ser sincronizado no momento.');
            return;
        }
        
        try {
            if($ent->getLastSyncDirection() === SyncDirection::PUSH && $ent->isSynced() && !$ent->isActive()) {
                $io->warning('Este entitlement já foi enviado ao Stripe e está inativo. Não é possível reenviar entitlements inativos.');
                return;
            }

            // verifica se o entitlement está arquivado e avisa o usuário
            if ($ent->isArchived()) {
                $io->warning('Este entitlement está arquivado e não pode ser exportado.');
                return;
            }

            // Verifica se o usuarios esta tentando arquivar um entitlement ativo
            if ($remoteEnt && $remoteEnt->active && !$ent->isActive()) {
                $io->warning('Este entitlement está marcado como arquivado localmente, mas está ativo no Stripe. Arquivar um entitlement é uma ação permanente no Stripe.');
                if (!$io->confirm('Deseja continuar com o push e arquivar este entitlement no Stripe?', false)) {
                    $io->note('Operação de push cancelada pelo usuário.');
                    return;
                }
            }

            // Informa ao usuário que o push atualizará o Stripe
            if ($io->confirm('O push irá atualizar todos os dados deste entitlement no Stripe. Deseja continuar?', true)) {
                $this->syncService->push($ent);
                $io->success('Exportação para o Stripe concluída com sucesso.');
            } else {
                $io->note('Operação de push cancelada pelo usuário.');
            }

        } catch (\Exception $e) {
            $io->error('Erro ao exportar para o Stripe: ' . $e->getMessage());
        }
    }

    /**
     * Constrói o array de ações disponíveis para o menu interativo.
     * @param Entitlement $ent
     * @return array<string, string>
     */
    private function buildAvailableActions(Entitlement $ent): array
    {
        $isArchived = $ent->isArchived();
        $isActive = $ent->isActive();
        
        $archivedWarningFormat = '<bg=red;fg=white>%s (Entitlement Arquivado) </>';
        $activeText = $isActive ? '❌ <fg=red>Desativar</>' : '✅ <fg=green>Ativar</>';

        $actions = [];

        // Lógica para Ações
        $actions[self::TOGGLE_ACTIVE] = $isArchived 
            ? sprintf($archivedWarningFormat, 'Desativado') 
            : $activeText;
        
        $actions[self::EDIT_NAME] = $isArchived 
            ? sprintf($archivedWarningFormat, '📝 Editar nome') 
            : '📝 Editar nome';
            
        $actions[self::EDIT_METADATA_TYPE] = $isArchived 
            ? sprintf($archivedWarningFormat, '📝 Editar tipo') 
            : '📝 Editar tipo';

        $actions[self::EDIT_METADATA_VALUE] = $isArchived 
            ? sprintf($archivedWarningFormat, '📝 Editar valor (Array)') 
            : '📝 Editar valor (Array)';

        // Sincronização
        $actions[StripeSetupCommand::PULL] = '⬇️  Importar (pull) do Stripe';
        
        $actions[StripeSetupCommand::PUSH] = $isArchived 
            ? sprintf($archivedWarningFormat, '⬆️  Exportar (push)') 
            : '⬆️  Exportar (push) para Stripe';

        // Voltar
        $actions[StripeSetupCommand::BACK] = '⬅️  Voltar';

        return $actions;
    }
    
    /**
     * Verifica a condição de arquivamento antes de executar handlers de edição/push.
     * Retorna true se a ação deve ser bloqueada.
     */
    private function blockIfArchived(Entitlement $ent, SymfonyStyle $io, string $choice): bool
    {
        if (!$ent->isArchived()) {
            return false;
        }
        
        if (in_array($choice, [self::EDIT_NAME, self::EDIT_METADATA_TYPE, self::EDIT_METADATA_VALUE])) {
            $io->warning('Este entitlement está arquivado e não pode ser editado.');
            return true;
        }

        if ($choice === StripeSetupCommand::PUSH) {
            $io->warning('Este entitlement está arquivado e não pode ser exportado.');
            return true;
        }
        
        // Ação TOGGLE_ACTIVE
        if ($choice === self::TOGGLE_ACTIVE) {
            $io->warning('Este entitlement está desativado e arquivado. Não é possível ativá-lo novamente.');
            return true;
        }
        
        return false;
    }

    private function findAndSelectEntitlement(SymfonyStyle $io): ?Entitlement
    {
        // Pede um único identificador
        $identifier = $io->ask('Informe o Stripe ID ou o Lookup Key do Entitlement');
        
        if (!$identifier) {
            $io->warning('Nenhum identificador informado. Retornando.');
            return null;
        }
        
        /** @var \Doctrine\Persistence\ObjectRepository $repo */
        $repo = $this->em->getRepository(Entitlement::class);

        // Tenta buscar PRIMEIRO pelo stripeId (Chave Única)
        /** @var Entitlement|null $ent */
        $ent = $repo->findOneBy(['stripeId' => $identifier]);
        
        if ($ent) {
            $io->text("✔️  Entitlement local encontrado pelo **Stripe ID** ({$ent->getStripeId()}).");
            return $ent;
        }

        // Se não encontrou, tenta buscar pelo Lookup Key (Pode retornar múltiplos)
        /** @var Entitlement[] $results */
        $results = $repo->findBy(['lookupKey' => $identifier]);

        if (empty($results)) {
            $io->error("Entitlement não encontrado com Stripe ID ou Lookup Key '{$identifier}'.");
            return null;
        }

        // Se encontrou MÚLTIPLOS resultados
        if (count($results) > 1) {
            $io->warning(sprintf(
                "Foram encontrados **%d Entitlements** com o Lookup Key '%s'.",
                count($results),
                $identifier
            ));

            // Cria a lista de opções para o usuário escolher
            $choices = [];
            foreach ($results as $result) {
                $status = $result->isActive() ? 'Ativo' : 'Arquivado';
                $choices[$result->getId()] = sprintf(
                    "[%s] %s (ID Local: %d | Stripe ID: %s)",
                    $status,
                    $result->getName() ?? $result->getLookupKey(),
                    $result->getId(),
                    $result->getStripeId() ?? 'N/A'
                );
            }

            // Adiciona uma opção de cancelamento
            $choices['cancel'] = 'Cancelar operação.';
            
            $question = new ChoiceQuestion(
                'Selecione o Entitlement que deseja gerenciar:',
                array_values($choices)
            );
            $question->setErrorMessage('Opção inválida.');
            
            $selectedChoice = $io->askQuestion($question);
            
            if ($selectedChoice === 'Cancelar operação.') {
                $io->warning('Operação cancelada.');
                return null;
            }

            // Encontra a chave (ID Local) da escolha selecionada
            $selectedId = array_search($selectedChoice, $choices);

            // Retorna a entidade selecionada
            return $repo->find($selectedId);
        }

        // Se encontrou APENAS UM resultado pelo Lookup Key
        $ent = $results[0];
        $io->text("✔️  Entitlement local encontrado pelo **Lookup Key** ({$ent->getLookupKey()}).");
        return $ent;
    }

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): void {

        $io->section('🔍 Buscar/Gerenciar Entitlement');

        /** @var Entitlement|null */
        $ent = $this->findAndSelectEntitlement($io);

        if (!$ent) {
            $io->error('Entitlement não encontrado.');
            return;
        }

        // Loop principal para o menu de gerenciamento
        while (true) {
            
            $this->renderer->render($output, [$ent]);
            $io->newLine();

            // Tenta obter o estado remoto para alertas em tempo real
            $remoteEnt = $this->syncService->retrieveRemote($ent->getStripeId());
            
            if ($remoteEnt && $remoteEnt->active === false && !$ent->isArchived()) {
                $io->warning('Este entitlement está inativo no Stripe. Recomenda-se arquivá-lo localmente para evitar conflitos.');
                // A sugestão de pull também está na lógica do handleToggleActive.
                if ($io->confirm('Deseja importar (pull) o status atual do Stripe para este entitlement agora?', false)) {
                    $this->handlePull($ent, $io);
                    continue; // Recomeça o loop para renderizar o status atualizado
                }
            }

            $io->newLine();

            $actions = $this->buildAvailableActions($ent); // Usa o método auxiliar

            $choice = ChoiceStringHelper::ask(
                $helper,
                $input,
                $output,
                'Ação:',
                $actions,
                self::TOGGLE_ACTIVE
            );

            if ($choice === StripeSetupCommand::BACK) {
                return; 
            }
            
            // Verifica e bloqueia ações se o Entitlement estiver Arquivado (exceto Pull)
            if ($ent->isArchived() && $choice !== StripeSetupCommand::PULL && $this->blockIfArchived($ent, $io, $choice)) {
                continue;
            }

            match ($choice) {
                self::TOGGLE_ACTIVE => $this->handleToggleActive($ent, $io, $remoteEnt),
                self::EDIT_NAME => $this->handleEditName($ent, $io),
                self::EDIT_METADATA_TYPE => $this->handleEditType($ent, $io),
                self::EDIT_METADATA_VALUE => $this->handleEditValue($ent, $io),
                StripeSetupCommand::PULL => $this->handlePull($ent, $io),
                StripeSetupCommand::PUSH => $this->handlePush($ent, $io, $remoteEnt),
                default => throw new \InvalidArgumentException('Opção inválida.'),
            };
        }
    }
}
