<?php

namespace App\Bundles\PaymentBundle\Command\Modules\Task;

use App\Bundles\PaymentBundle\Command\Modules\Support\PriceTableRenderer;
use App\Bundles\PaymentBundle\Command\Modules\Support\ProductTableRenderer;
use App\Bundles\PaymentBundle\Command\StripeSetupCommand;
use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Repository\ProductRepository;
use App\Console\Navigation\ConsoleBackSignal;
use App\Helper\Console\ChoiceStringHelper;
use App\Bundles\PaymentBundle\Entity\Product as LocalProduct;
use App\Bundles\PaymentBundle\Entity\Price as LocalPrice;
use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Bundles\PaymentBundle\Enum\SyncDirection;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use App\Bundles\PaymentBundle\Repository\EntitlementRepository;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ProductSyncService;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeProductService;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

final class SearchProductTask
{
    public function __construct(
        private readonly ProductSyncService $syncService,
        private readonly ProductTableRenderer $renderer,
        private readonly ProductRepository $productRepository,
        private readonly StripeProductService $productService,
        private readonly PriceTableRenderer $priceTableRenderer,
        private readonly EntitlementRepository $entitlementRepository,
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Retorna um produto pelo nome, ID local ou ID Stripe.
     */
    public function getProduct(string $identifier): ?LocalProduct
    {
        $product = $this->productRepository->findOneBy(['id' => $identifier]) ??
                   $this->productRepository->findOneBy(['name' => $identifier]) ??
                   $this->productRepository->findOneBy(['stripeId' => $identifier]);
        return $product;
    }

    public function run(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper
    ): void {
        $io->section('🔎 Buscar / Gerenciar Produto');

        while (true) {
            try {
                // Pergunta de busca, permitindo retorno imediato
                $query = $helper->ask($input, $output, new Question('Nome, ID local ou ID Stripe (ou deixe vazio para sair): '));

                if (empty($query)) {
                    // Se a busca for vazia aqui, saímos da Task inteira.
                    $io->note('Operação cancelada.');
                    return;
                }

                $product = $this->getProduct($query);

                if ($product === null) {
                    $io->error('Nenhum produto encontrado.');
                    if (!$this->askTryAgain($input, $output, $helper)) {
                        return; // Sai da Task
                    }
                    $io->newLine();
                    continue; // Tenta buscar novamente
                }

                // Bloco de AÇÕES (Loop interno, focado em gerenciar o produto encontrado)
                $this->manageProductActions($io, $input, $output, $helper, $product);
                
                // Depois que o usuário sai do manageProductActions (usando '7' - Voltar), 
                // este loop externo (busca) continua, pedindo uma nova busca.

            } catch (\Exception $e) {
                // Tratamento de erros gerais
                $io->error('Erro durante a busca: ' . $e->getMessage());
                if (!$this->askTryAgain($input, $output, $helper)) {
                    return;
                }
            }
        }
    }

    /**
     * Novo método para gerenciar ações em um produto específico.
     * Mova a lógica do menu de ações para cá.
     */
    private function manageProductActions(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper,
        LocalProduct $product
    ): void {
        // Este loop infinito agora gerencia as ações para o produto ENCONTRADO
        while (true) {
            try {
                // Exibir o status atual do produto ANTES do menu de ações
                $io->section(sprintf('Gerenciando: %s', $product->getName()));
                $this->renderer->renderLocal($output, [$product]);
                $io->newLine();
                
                $askKey = ChoiceStringHelper::ask(
                    $helper,
                    $input,
                    $output,
                    'Ação:',
                    [
                        '0' => '✏️  Atualizar informações',
                        '1' => $product->isActive() ? '❌ Desativar' : '✅ Ativar',
                        '2' => '💲 Gerenciar Preço Padrão',
                        '3' => '🖼️  Atualizar Recursos de Marketing',
                        '4' => '⬇️  Importar do Stripe (pull)',
                        '5' => '⬆️  Enviar para o Stripe (push)',
                        '6' => '🗑️  Excluir',
                        '7' => '📋 Listar Entitlements Associados (Local)',
                        '8' => '➕ Adicionar Entitlement a este Produto',
                        StripeSetupCommand::BACK => '⬅️  Voltar para a Busca', // Nome alterado para clareza
                    ],
                    StripeSetupCommand::BACK
                );

                if ($askKey === StripeSetupCommand::BACK) {
                    $io->note('<< Voltou para a Busca.');
                    return; // Sai deste loop interno, voltando para o loop de busca no run()
                }
                
                match ($askKey) {
                    '0' => $this->update($io, $input, $output, $helper, $product),
                    '1' => $this->toggleActive($io, $product),
                    '2' => $this->toggleDefaultPrice($io, $input, $output, $helper, $product),
                    '3' => $this->handleMarketingFeatures($io, $input, $output, $helper, $product),
                    '4' => $this->handlePull($product, $io),
                    '5' => $this->handlePush($product, $io),
                    '6' => $this->delete($io, $product),
                    '7' => $this->listEntitlements($io, $product),
                    '8' => $this->addEntitlement($io, $input, $output, $helper, $product),
                    default => $io->warning('Opção inválida.'),
                };

                // Se a ação for '6' (Excluir), precisamos sair deste loop.
                if ($askKey === '6') {
                    // Assumindo que o delete retorna true se bem sucedido
                    if ($this->delete($io, $product)) {
                        return; // Sai deste loop interno e volta para o loop de busca
                    }
                }


            } catch (ConsoleBackSignal) {
                // Se esta exceção for lançada dentro de uma das sub-tarefas, 
                // ela sairá do loop interno (manageProductActions) e voltará para o loop de busca.
                return;
            }
        }
    }

    private function listEntitlements(SymfonyStyle $io, LocalProduct $product): void
    {
        $entitlements = $product->getEntitlements()->toArray();

        if (empty($entitlements)) {
            $io->warning('Nenhum entitlement associado a este produto.');
            return;
        }

        $io->section(sprintf('📋 Entitlements associados a "%s":', $product->getName()));
        $rows = [];
        /** @var Entitlement $entitlement */
        foreach ($entitlements as $entitlement) {
            $rows[] = [
                $entitlement->getId(),
                $entitlement->getName(),
                $entitlement->getLookupKey(),
                $entitlement->getType()->name, // Exibe o nome do Enum
                $entitlement->isActive() ? '✅ Sim' : '❌ Não',
            ];
        }
        
        $io->table(
            ['ID', 'Nome', 'Lookup Key', 'Tipo', 'Ativo'],
            $rows
        );
        $io->newLine();

        // Opção para remover entitlement e voltar
        if ($io->confirm('Deseja remover algum entitlement deste produto?', false)) {
            // Preparar as opções de escolha
            $entitlementNames = array_map(fn($e) => $e->getName(), $entitlements);

            // Adicionar a opção de CANCELAR
            $choices = $entitlementNames;
            $cancelOption = '⬅️  Cancelar remoção';
            $choices[] = $cancelOption; // Adiciona a opção de cancelar ao final da lista
            
            // Usar o ChoiceQuestion (io->choice)
            $entitlementToRemove = $io->choice(
                'Qual entitlement deseja remover?', 
                $choices, 
                // O valor padrão pode ser o último elemento (Cancelar)
                $cancelOption
            );

            // Verificar se o usuário cancelou
            if ($entitlementToRemove === $cancelOption) {
                $io->note('Remoção cancelada.');
                return; // Sai do bloco de remoção e volta ao menu de ações do produto
            }

            // Se não cancelou, prosseguimos com a busca e remoção do Entitlement:
            $entitlementEntity = null;
            foreach ($entitlements as $entitlement) {
                if ($entitlement->getName() === $entitlementToRemove) {
                    $entitlementEntity = $entitlement;
                    break;
                }
            }

            if ($entitlementEntity) {
                $product->removeEntitlement($entitlementEntity);
                // Marca o produto como necessitando de sincronização
                $newStatus = $product->getSyncStatus() === SyncStatus::LOCAL_ONLY
                    ? SyncStatus::LOCAL_ONLY
                    : SyncStatus::CONFLICT;
                $product->setSyncStatus($newStatus);
                $this->em->persist($product);
                $this->em->flush();
                $io->success(sprintf('Entitlement "%s" removido do produto "%s". Execute o Push para sincronizar com o Stripe.', $entitlementEntity->getName(), $product->getName()));
            } else {
                $io->error('Entitlement não encontrado.');
            }
        }
    }

    private function addEntitlement(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper,
        LocalProduct $product
    ): void {
        $entitlementNameOrKey = $helper->ask($input, $output, new Question('Nome ou Lookup Key do Entitlement a adicionar: '));

        if (empty($entitlementNameOrKey)) {
            $io->warning('Nome do entitlement não pode ser vazio.');
            return;
        }

        /** @var Entitlement|null $entitlement */
        $entitlement = $this->entitlementRepository->findOneBy(['name' => $entitlementNameOrKey]) ??
                       $this->entitlementRepository->findOneBy(['lookupKey' => $entitlementNameOrKey]);

        if (!$entitlement) {
            $io->error('Entitlement não encontrado.');
            return;
        }

        // Verifica se o entitlement já está sincronizado como o stripe caso o contrário gerer message de erro 
        if (!$entitlement->getStripeId() || !$entitlement->isSynced()) {
            $io->error('O entitlement não está sincronizado com o Stripe. Sincronize-o antes de adicioná-lo ao produto.');
            return;
        }

        // Verificar se o entitlement já está associado ao produto
        if ($product->getEntitlements()->contains($entitlement)) {
            $io->warning('Este entitlement já está associado a este produto.');
            return;
        }

        // Verificar se o entitlement esta ativo
        if (!$entitlement->isActive()) {
            $io->warning('Este entitlement está inativo. Ative-o antes de adicioná-lo ao produto.');
            return;
        }

        $product->addEntitlement($entitlement);
        // Marca o produto como necessitando de sincronização
        $newStatus = $product->getSyncStatus() === SyncStatus::LOCAL_ONLY
            ? SyncStatus::LOCAL_ONLY
            : SyncStatus::CONFLICT;
        $product->setSyncStatus($newStatus);
        $this->em->persist($product);
        $this->em->flush();

        $io->success(sprintf('Entitlement "%s" adicionado ao produto "%s". Execute o Push para sincronizar com o Stripe.', $entitlement->getName(), $product->getName()));
    }

    public function delete(SymfonyStyle $io, LocalProduct $product): bool
    {
        if (!$io->confirm(sprintf('Excluir "%s" (%s)?', $product->getName(), $product->getId()))) {
            return false;
        }

        try {
            $this->productService->deleteProduct($product->getStripeId());
            $this->em->remove($product);
            $this->em->flush();
            $io->success('Removido com sucesso do Stripe e do banco de dados local.');
            return true;
        } catch (UserFacingException $e) {
            $io->error($e->getMessage());
            return false;
        }
    }

    /**
     * Gerencia a lista de 'marketing_features' de um produto.
     */
    public function handleMarketingFeatures(SymfonyStyle $io, InputInterface $input, OutputInterface $output, HelperInterface $helper, LocalProduct $product): void
    {

        $io->section(sprintf('🖼️ Recursos de Marketing para "%s"', $product->getName()));
        
        $currentFeaturesRaw = $product->getMarketingFeatures() ?? []; 
        $currentFeatures = array_map(function ($f) {
            // Verifica se o item é um objeto ou um array antes de tentar acessá-lo
            $name = is_object($f) ? $f->name : ($f['name'] ?? null);
            
            // Retorna a estrutura de array consistente para uso posterior (adicionar/remover)
            return ['name' => $name]; 
        }, $currentFeaturesRaw);

        if (!empty($currentFeatures)) {
            $io->writeln('Recursos atuais:');
            foreach ($currentFeatures as $feature) {
                $io->writeln(sprintf('- %s', $feature['name'])); // Acessa como array
            }
        } else {
            $io->note('Nenhum recurso de marketing configurado.');
        }

        // Pega os Entitlements técnicos associados ao Produto (assumindo o método getEntitlements)
        $associatedEntitlements = $product->getEntitlements();
        $entitlementNames = [];
        
        foreach ($associatedEntitlements as $entitlement) {
            // Verifica se o Entitlement já está na lista de Marketing Features para evitar duplicidade
            $isAlreadyMarketingFeature = false;
            foreach ($currentFeatures as $feature) {
                if ($feature['name'] === $entitlement->getName()) {
                    $isAlreadyMarketingFeature = true;
                    break;
                }
            }
            if (!$isAlreadyMarketingFeature) {
                $entitlementNames[$entitlement->getName()] = $entitlement->getName();
            }
        }

        $options = [
            '1' => 'Adicionar novo recurso (manual)',
            '1.5' => 'Adicionar recurso técnico (Entitlement)',
            '2' => 'Remover recurso existente',
            '3' => 'Limpar todos os recursos',
            '4' => 'Voltar',
        ];

        $action = $helper->ask($input, $output, new ChoiceQuestion('Escolha uma ação:', array_values($options), 3));

        $newFeaturesPayload = null; // O payload final a ser enviado

        switch ($action) {
            case $options['1']: // Adicionar
                $name = $helper->ask($input, $output, new Question('Nome do novo recurso (até 80 caracteres): '));
                if (!empty($name)) {
                    $currentFeatures[] = ['name' => $name]; // Adiciona ao array local
                    $newFeaturesPayload = $currentFeatures; // Define o payload
                    $io->success(sprintf('Recurso "%s" pronto para ser salvo.', $name));
                } else {
                    $io->warning('Nome do recurso não pode ser vazio.');
                }
                break;
            case $options['1.5']: // Adicionar recurso técnico (Entitlement)
                if (empty($entitlementNames)) {
                    $io->note('Todos os Entitlements associados já estão na lista de Marketing Features.');
                    break;
                }
                
                $featureToSelect = $helper->ask($input, $output, new ChoiceQuestion('Qual Entitlement técnico adicionar como recurso de marketing?', array_values($entitlementNames)));
                
                if (!empty($featureToSelect)) {
                    $currentFeatures[] = ['name' => $featureToSelect];
                    $newFeaturesPayload = $currentFeatures;
                    $io->success(sprintf('Entitlement "%s" adicionado como recurso de marketing.', $featureToSelect));
                }
                break;

            case $options['2']: // Remover
                if (empty($currentFeatures)) {
                    $io->warning('Não há recursos para remover.');
                    break;
                }
                // Mapeia os nomes para a escolha
                $featureChoices = array_map(fn($f) => $f['name'], $currentFeatures);
                $featureToRemove = $helper->ask($input, $output, new ChoiceQuestion('Qual recurso remover?', $featureChoices));
                
                // Filtra o array
                $newFeaturesPayload = array_filter($currentFeatures, fn($f) => $f['name'] !== $featureToRemove);
                // Re-indexa o array para a API do Stripe
                $newFeaturesPayload = array_values($newFeaturesPayload); 
                $io->success(sprintf('Recurso "%s" pronto para ser removido.', $featureToRemove));
                break;

            case $options['3']: // Limpar
                if ($io->confirm('Tem certeza que deseja limpar TODOS os recursos de marketing?', false)) {
                    $newFeaturesPayload = []; // Define o payload como um array vazio
                    $io->success('Todos os recursos de marketing prontos para serem removidos.');
                }
                break;

            case $options['4']: // Voltar
                $io->note('Nenhuma alteração salva.');
                return;
        }

        // Se uma ação (1, 2 ou 3) foi tomada, $newFeaturesPayload não será nulo
        if ($newFeaturesPayload !== null) {
            $newStatus = $product->getSyncStatus() === SyncStatus::LOCAL_ONLY
                ? SyncStatus::LOCAL_ONLY
                : SyncStatus::CONFLICT;

            $product->setMarketingFeatures($newFeaturesPayload)
                    ->setSyncStatus($newStatus)
                    ->setUpdatedAt(new \DateTimeImmutable());

            $this->em->persist($product);
            $this->em->flush();

            $io->success('Alterações locais salvas. Execute o push para sincronizar com o Stripe.');
        }
    }

    /**
     * Define/Remove o preço padrão (DefaultPrice) de um produto local.
     */
    public function toggleDefaultPrice(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper,
        LocalProduct $product
    ): void {
        
        // Remover preço padrão existente
        if ($product->getDefaultPrice()) {
            $desc = $product->getDefaultPrice()->getNickname() ?? $product->getDefaultPrice()->getUnitAmount();
            if (!$io->confirm(sprintf('Remover "%s" como preço padrão de "%s"?', $desc, $product->getName()))) {
                return;
            }
            try {
                $newStatus = $product->getSyncStatus() === SyncStatus::LOCAL_ONLY
                    ? SyncStatus::LOCAL_ONLY
                    : SyncStatus::CONFLICT;

                $product->setDefaultPrice(null)
                ->setSyncStatus($newStatus);
                $this->em->persist($product);
                $this->em->flush();
                $io->success('Preço padrão removido.');
            } catch (UserFacingException $e) {
                $io->error($e->getMessage());
            }
            return;
        }

        // Selecionar novo preço padrão
        $io->note(sprintf('Definindo preço padrão para "%s"', $product->getName()));

        try {
            /** @var LocalPrice[] $localPrices */
            $localPrices = $product->getPrices()->toArray(); 

            if (empty($localPrices)) {
                $io->warning('Não há preços locais associados a este produto. Primeiro crie preços locais.');
                return;
            }
            
            $choices = [];
            $priceMap = []; // Para mapear a escolha de volta ao objeto LocalPrice
            
            // Mapeia os preços para opções de console
            /** @var LocalPrice $price */
            foreach ($localPrices as $price) {
                $amountFormatted = number_format($price->getUnitAmount() / 100, 2, ',', '.');
                $interval = $price->getRecurring()?->getIntervalType() ? " / {$price->getRecurring()->getIntervalType()->value}" : '';
                $label = sprintf(
                    '[ID %d] %s %s%s (%s)',
                    $price->getId(),
                    strtoupper($price->getCurrency()),
                    $amountFormatted,
                    $interval,
                    $price->getNickname() ?? 'Sem Nickname'
                );
                
                $choices[$price->getId()] = $label;
                $priceMap[$price->getId()] = $price;
            }
            
            $choices['cancel'] = '⬅️  Cancelar seleção';

            // Pergunta de seleção com as opções de preço
            $selectionQuestion = new ChoiceQuestion(
                'Qual preço deseja definir como padrão?',
                array_values($choices),
                0
            );

            $selectedLabel = $helper->ask($input, $output, $selectionQuestion);
            
            if ($selectedLabel === '⬅️  Cancelar seleção') {
                $io->note('Operação cancelada.');
                return;
            }

            // Encontra o ID e o objeto selecionado usando o mapeamento
            $selectedPriceId = array_search($selectedLabel, $choices);
            $selectedPrice = $priceMap[$selectedPriceId] ?? null;

            if (!$selectedPrice) {
                $io->error('Seleção inválida.');
                return;
            }

            // Confirmação (após seleção, não é mais necessário o render na seção)
            $io->section('Preço Selecionado:');
            $this->priceTableRenderer->render($output, [$selectedPrice]);
            $io->newLine();

            if (!$io->confirm(sprintf('Definir este preço como padrão para "%s"?', $product->getName()), true)) {
                $io->note('Operação cancelada.');
                return;
            }

            // Define o preço padrão
            $newStatus = $product->getSyncStatus() === SyncStatus::LOCAL_ONLY
                ? SyncStatus::LOCAL_ONLY
                : SyncStatus::CONFLICT;
            $product->setDefaultPrice($selectedPrice)
                    ->setSyncStatus($newStatus)
                    ->setUpdatedAt(new \DateTimeImmutable());
            $this->em->persist($product);
            $this->em->flush();

            $io->success(sprintf('Preço "%s" definido como padrão! Execute o push para sincronizar.', $selectedPrice->getNickname() ?? $selectedPrice->getUnitAmount()));
            
            if ($io->confirm('Deseja enviar (push) as alterações para o Stripe agora?', true)) {
                 $this->handlePush($product, $io);
            }
        } catch (UserFacingException $e) {
            $io->error($e->getMessage());
        } catch (\Throwable $e) {
            $io->error('Erro inesperado: ' . $e->getMessage());
        }
    }

    public function toggleActive(SymfonyStyle $io, LocalProduct $product): void
    {
        $new = !$product->isActive();
        try {
            $product->setActive($new);
            $newStatus = $product->getSyncStatus() === SyncStatus::LOCAL_ONLY
                ? SyncStatus::LOCAL_ONLY
                : SyncStatus::CONFLICT;
            $product->setSyncStatus($newStatus);
            $this->em->persist($product);
            $this->em->flush();
            $io->success($new ? 'Ativado!' : 'Desativado!');
        } catch (UserFacingException $e) {
            $io->error($e->getMessage());
        }
    }

    private function update(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        HelperInterface $helper,
        LocalProduct $product
    ): void {

        $choices = [
            '1' => 'Nome',
            '2' => 'Descrição',
            '3' => 'Tipo',
            '4' => 'Cancelar'
        ];

        $field = $helper->ask(
            $input,
            $output,
            new ChoiceQuestion('O que deseja atualizar?', array_values($choices), 3)
        );

        switch ($field) {
            case $choices['1']:
                $new = $helper->ask($input, $output, new Question('Novo nome:', $product->getName()));
                if ($new !== $product->getName()) $product->setName($new);
                break;

            case $choices['2']:
                $new = $helper->ask($input, $output, new Question('Nova descrição:', $product->getDescription() ?? ''));
                $product->setDescription($new);
                break;

            case $choices['3']:
                $types = PlanProfileType::cases();
                $labels = array_map(fn($t) => $t->getName(), $types);

                $question = new ChoiceQuestion('Novo tipo:', $labels);
                $label = $helper->ask($input, $output, $question);

                $chosen = $types[array_search($label, $labels)];

                $meta = $product->getMetadata()?->toArray() ?? [];
                $meta['profile_type'] = $chosen->value;

                $product->setMetadata($meta);
                break;

            default:
                return;
        }
        $newStatus = $product->getSyncStatus() === SyncStatus::LOCAL_ONLY
            ? SyncStatus::LOCAL_ONLY
            : SyncStatus::CONFLICT;
        $product->setSyncStatus($newStatus)
                ->setUpdatedAt(new \DateTimeImmutable());
        $this->em->persist($product);
        $this->em->flush();

        $io->success('Produto atualizado!, Execute o push para sincronizar com o Stripe.');
    }

    private function handlePull(LocalProduct $product, SymfonyStyle $io): void
    {
         try {
            if (!$product->getStripeId()) {
                $io->warning('Este produto não possui um ID do Stripe associado. Possívelmente só foi criado localmente.');
                return;
            }

            // Informa ao usuário que o pull sobrecreverá dados locais
            if ($io->confirm('O pull irá sobrescrever os dados locais deste produto. Deseja continuar?', true)) {
                $this->syncService->pull($product->getStripeId());
                $io->success('Importação do Stripe concluída com sucesso.');
            } else {
                $io->note('Operação de pull cancelada pelo usuário.');
            }
        } catch (\Exception $e) {
            $io->error('Erro ao importar do Stripe: ' . $e->getMessage());
        }
    }

    private function handlePush(LocalProduct $product, SymfonyStyle $io): void
    {
        if (!$product->needsSync()) {
            $io->warning('Este produto não precisa ser sincronizado no momento.');
            return;
        }
        
        try {
            if($product->getLastSyncDirection() === SyncDirection::PUSH && $product->isSynced()) {
                $io->warning('Este produto já foi enviado ao Stripe e está sincronizado.');
                return;
            }

            // Informa ao usuário que o push atualizará o Stripe
            if ($io->confirm('O push irá atualizar os dados deste produto no Stripe. Deseja continuar?', true)) {
                $this->syncService->push($product);
                $io->success('Exportação para o Stripe concluída com sucesso.');
            } else {
                $io->note('Operação de push cancelada pelo usuário.');
            }

        } catch (\Exception $e) {
            $io->error('Erro ao exportar para o Stripe: ' . $e->getMessage());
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
            ['0' => '🔁 Tentar novamente', '1' => '❌ Cancelar'],
            '0'
        );

        return $key === '0';
    }
}
