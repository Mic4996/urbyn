<?php

namespace App\Bundles\PluginsBundle\Service\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\BookingOrder;
use App\Bundles\PluginsBundle\Entity\Booking\OrderItem;
use App\Enum\OrderStatus;
use App\Bundles\PluginsBundle\Repository\Booking\OrderRepository;
use App\Context\UserContext;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Helper\NumberHelper;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;

class OrderService
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly UserContext $userContext,
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Localiza, devolve estoque e remove fisicamente pedidos DRAFT expirados.
     */
    public function cleanupExpiredDrafts(int $minutes = 30): int
    {
        $expirationDate = new \DateTimeImmutable("-{$minutes} minutes");
        $expiredOrders = $this->orderRepository->findExpiredDrafts($expirationDate);
        $count = 0;

        foreach ($expiredOrders as $order) {
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order) {
                // Devolvemos os itens ao estoque primeiro
                $this->releaseOrderItems($order);

                // Removemos fisicamente o pedido e seus itens (cascade remove)
                $em->remove($order);
                
                $this->logger->info('Rascunho expirado removido e estoque devolvido', [
                    'orderId' => $order->getId(),
                    'context' => 'cleanup'
                ]);
            });
            $count++;
        }

        return $count;
    }

     /**
     * Libera todos os itens de um pedido de volta para o estoque.
     * Útil para cancelamentos ou expiração de pedidos.
     */
    public function releaseOrderItems(BookingOrder $order): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order) {
            foreach ($order->getItems() as $item) {
                /** @var OrderItem $item */
                $bookableItem = $item->getBookableItem();
                $quantity = (float) $item->getQuantity();

                if ($quantity <= 0) {
                    continue;
                }

                // Devolve a quantidade ao estoque disponível
                $this->increaseStock($bookableItem, $quantity, $em);

                // Reativa a disponibilidade do item se ele estava esgotado
                // Se a nova quantidade for maior ou igual ao mínimo selecionável, ele volta a ser disponível
                if (!$bookableItem->isAvailable() && $bookableItem->getQuantityAvailable() >= (float) $bookableItem->getMinQuantity()) {
                    $bookableItem->setIsAvailable(true);
                    $em->persist($bookableItem);
                }

                $this->logger->info('Item devolvido ao estoque via cancelamento', [
                    'orderId' => $order->getId(),
                    'bookableItemId' => $bookableItem->getId(),
                    'quantity' => $quantity
                ]);
            }
        });
    }

    /**
     * Obtém ou cria um pedido (Order) com base no catálogo e status fornecidos.
     * Se nenhum pedido for encontrado e $autoCreate for true, um novo pedido DRAFT será criado.
     * Se o pedido for de convidado e o usuário fizer login, o pedido será automaticamente vinculado ao usuário.
     */
    public function getOrder(Catalog $catalog, OrderStatus $status, bool $autoCreate = true): ?BookingOrder
    {
        $user = $this->userContext->getUser();
        $guestId = $this->userContext->getGuestId();

        $order = $this->orderRepository->findOneByUserOrGuestIdentifier(
            $status,
            $catalog,
            $user,
            $guestId
        );
        if ($order === null && !$autoCreate) {
            return null;
        }

        // Se não encontrou e autoCreate está habilitado cria um novo
        if ($order === null) {

            if ($this->getOrderInProgress($catalog) !== null) {
                throw new UserFacingException('Você possui um pedido em andamento. Aguarde a finalização para iniciar um novo pedido.');
            }

            return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($catalog, $user, $guestId) {
                $order = (new BookingOrder())
                    ->setStatus(OrderStatus::DRAFT)
                    ->setCatalog($catalog)
                    ->setSeller($catalog->getWorkspace())
                    ->setSellerName(
                        $catalog->getWorkspace()->getName()
                    );

                if ($user !== null) {
                    $order->setUser($user);
                } else {
                    $order->setGuestIdentifier($guestId);
                }

                $em->persist($order);

                return $order;
            });
        }

        // Se o usuário fez login e o pedido atual pertence a um guest atualiza o vínculo
        if ($user !== null && $order->isGuest()) {
            $this->upgradeGuestOrderToUser($order, $user);
        }

        return $order;
    }

    /**
     * Atualiza um pedido de convidado para associá-lo ao usuário autenticado.
     * Esse processo é atômico e seguro, garantindo consistência no banco.
     */
    private function upgradeGuestOrderToUser(BookingOrder $order, User $user): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order, $user) {
            $order
                ->setUser($user)
                ->setGuestIdentifier(null);

            $em->persist($order);

            // Limpar o id guest
            $this->userContext->clearGuestId();
        });
    }

    /**
     * Obtém um pedido (Order) que ainda está em progresso (não finalizado).
     *
     * @param Catalog $catalog O catálogo ao qual o pedido pertence.
     * @return BookingOrder|null O pedido em progresso ou null se não houver nenhum.
     */
    private function getOrderInProgress(Catalog $catalog): ?BookingOrder
    {
        $user = $this->userContext->getUser();
        $guestId = $this->userContext->getGuestId();

        // Pedidos em progresso = ainda não finalizados
        $statuses = [
            OrderStatus::DRAFT,
            OrderStatus::AWAITING_CONFIRMATION,
            OrderStatus::AWAITING_PAYMENT,
            //OrderStatus::PROCESSING,
        ];

        return $this->orderRepository->findOneByUserOrGuestIdentifierAndStatuses(
            $statuses,
            $catalog,
            $user,
            $guestId
        );
    }

    /**
     * Adiciona um item a um pedido (Order).
     * Se o item já existir no pedido, sua quantidade será atualizada.
     * A operação é realizada de forma atômica dentro de uma transação.
     *
     * @param FormInterface $form O formulário contendo os dados do item a ser adicionado.
     * @param BookableItem $bookableItem O item reservável a ser adicionado ao pedido.
     * @param Catalog $catalog O catálogo ao qual o item pertence.
     * @throws UserFacingException Se o item não pertencer ao catálogo, não estiver disponível,
     *                             ou se ocorrer qualquer erro durante a operação.
     */
    public function addItem(
        FormInterface $form, 
        BookableItem $bookableItem, 
        Catalog $catalog
        ): void {

        // Verificar se o item está disponível no catálogo
        if ($bookableItem->getCatalog() !== $catalog) {
            throw new UserFacingException('Item reservável não pertence a este catálogo.');
        }

        if(!$bookableItem->isAvailable() && !$this->inDraftOrder($bookableItem, $catalog)){ 
           throw new UserFacingException('Este item não está mais disponível para reserva.');
        }

        $order = $this->getOrder($catalog, OrderStatus::DRAFT, true);
        if ($order === null) {
            throw new UserFacingException('Algo deu errado. Não foi possível adicionar o item a sua lista de pedido');
        }

        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($form, $bookableItem, $order, $catalog) {

            // Verifica se o item já está na lista e se estiver, atualiza
            $existingOrderItem = $order->getItems()->filter(function ($item) use ($bookableItem) {
                return $item->getBookableItem()->getId() === $bookableItem->getId();
            })->first();

            // Obtém a quantidade do formulário
            $newQuantity = $this->getDesiredQuantity($form);

            // Variável para rastrear a diferença líquida no estoque.
            $stockDelta = 0.0;
            if ($existingOrderItem) {

                $currentQuantityFloat = (float) $existingOrderItem->getQuantity();
                
                // Calcula a diferença que será dada baixa no estoque.
                // Se a nova quantidade for 10 e a antiga 5, a diferença é 5.
                $stockDelta = $newQuantity - $currentQuantityFloat;
                if ($newQuantity > $bookableItem->getMaxQuantity()) {
                    throw new UserFacingException('A quantidade total excede a quantidade máxima permitida para este item.');
                }
                
                // Atualiza a quantidade
                $existingOrderItem->setQuantity($newQuantity)
                ->setUnitPrice($bookableItem->getUnitAmount());

                // Define a cor e o tamanho usando o novo método
                $this->defineColorAndSize($bookableItem, $existingOrderItem, $form, $catalog);
                $em->persist($existingOrderItem); 
                
            } else {

                // Cria um novo OrderItem e adiciona à Order
                $orderItem = (new OrderItem())
                    ->setBookableItem($bookableItem)
                    ->setQuantity($newQuantity)
                    ->setUnitPrice($bookableItem->getUnitAmount());

                // Define a cor e o tamanho usando o novo método
                $this->defineColorAndSize($bookableItem, $orderItem, $form, $catalog);
                $stockDelta = $newQuantity;

                if ($orderItem->getQuantity() > $bookableItem->getMaxQuantity()) {
                    throw new UserFacingException('A quantidade excede a quantidade máxima permitida para este item.');
                }

                $em->persist($orderItem);
                $order->addItem($orderItem);
            }

            // Se $stockDelta for maior que zero, é uma baixa.
            if ($stockDelta !== 0.0) {
                // Passamos a variação (diferença) para o método de estoque
                $this->updateStock($bookableItem, $stockDelta);
            }
        });
    }

    /**
     * Verifica se um BookableItem já está presente no pedido DRAFT do usuário.
     *
     * @param BookableItem $bookableItem O item reservável a ser verificado.
     * @param Catalog $catalog O catálogo ao qual o item pertence.
     * @return bool True se o item estiver no pedido DRAFT, false caso contrário.
     */
    public function inDraftOrder(BookableItem $bookableItem, Catalog $catalog): bool
    {
        $order = $this->getOrder($catalog, OrderStatus::DRAFT, false);
        if (!$order) {
            return false;
        }

        // Verifica se o item existe na coleção de OrderItems.
        return $order->getItems()->exists(function($key, $orderItem) use ($bookableItem) {
            /** @var OrderItem $orderItem */
            return $orderItem->getBookableItem()->getId() === $bookableItem->getId();
        });
    }

    /**
     * Obtem a quantidade desejada do formulário, convertendo-a para float.
     *
     * @param FormInterface $form O formulário contendo o campo 'quantity' ou 'customQuantity'.
     * @return float A quantidade desejada como float.
     * @throws UserFacingException Se a quantidade for inválida.
     */
    private function getDesiredQuantity(FormInterface $form): float
    {
        $quantity = $form->get('quantity')->getData();
        if ($quantity === null) {
            throw new UserFacingException('Quantidade inválida. Por favor, selecione uma quantidade válida.');
        }
        
        if ($quantity === 'custom') {
            $quantityString = $form->get('customQuantity')->getData();
        } else {
            $quantityString = (string) $quantity;
        }

        // Limpa a string: Remove qualquer coisa que não seja dígito (0-9), vírgula (,) ou ponto (.).
        $cleanedString = preg_replace('/[^\d,\.]/', '', $quantityString);
        
        // Padroniza o separador decimal:
        // Ex: "0.5" vira "0,5"
        if (str_contains($cleanedString, '.') && !str_contains($cleanedString, ',')) {
            $cleanedString = str_replace('.', ',', $cleanedString);
        }
        
        $parsedQuantity = NumberHelper::parseLocalizedNumber($cleanedString);
        if ($parsedQuantity === false) {
            throw new UserFacingException('Quantidade inválida. Por favor, insira um número válido (ex: 7 ou 0,500).');
        }
        
        return (float) $parsedQuantity;
    }

    /**
     * Define as cores e tamanhos do item com base nas configurações do catálogo.
     *
     * @param BookableItem $bookableItem O item reservável.
     * @param OrderItem $orderItem O item do pedido.
     * @param FormInterface $form O formulário contendo os campos 'bookableItemColor' e 'bookableItemSize'.
     * @param Catalog $catalog O catálogo ao qual o item pertence.
     * @throws UserFacingException Se a cor ou tamanho selecionados não forem válidos.
     */
    private function defineColorAndSize(
        BookableItem $bookableItem, 
        OrderItem $orderItem, 
        FormInterface $form, 
        Catalog $catalog
    ): void {

        // Obtém as configurações do catálogo
        $catalogSettings = $catalog->getSettings();
        
        // Cores
        if ($catalogSettings->getHasColors() && !$bookableItem->getColors()->isEmpty()) {
            $colorField = $form->get('bookableItemColor');
            $selectedColor = $colorField->getData();

            if (!$selectedColor) {
                throw new UserFacingException('Por favor, selecione uma cor para o item.');
            }

            // Verifica se a cor selecionada realmente pertence ao item
            if (!$bookableItem->getColors()->contains($selectedColor)) {
                throw new UserFacingException('A cor selecionada não é válida.');
            }
            
            $orderItem->setBookableItemColor($selectedColor);
        }

        // Tamanhos
        if ($catalogSettings->getHasSizes() && !$bookableItem->getSizes()->isEmpty()) {
            $sizeField = $form->get('bookableItemSize');
            $selectedSize = $sizeField->getData();

            if (!$selectedSize) {
                throw new UserFacingException('Por favor, selecione um tamanho para o item.');
            }

            // Verifica se o tamanho selecionado realmente pertence ao item
            if (!$bookableItem->getSizes()->contains($selectedSize)) {
                throw new UserFacingException('O tamanho selecionado não é válido.');
            }
            
            $orderItem->setBookableItemSize($selectedSize);
        }
    }

    /**
     * Deduz a quantidade do estoque do item e atualiza sua disponibilidade.
     * 
     * @param BookableItem $item O item reservável.
     * @param float $quantityDelta A variação na quantidade (positiva para adicionar, negativa para remover).
     * @throws UserFacingException Se a quantidade solicitada exceder o estoque disponível.
     */
    private function updateStock(BookableItem $item, float $quantityDelta): void
    {
        // Converte a disponibilidade atual para float para o cálculo
        $currentAvailable = (float) $item->getQuantityAvailable();
        
        // Calcula o novo estoque
        $newAvailableFloat = $currentAvailable - $quantityDelta;
        
        // O estoque nunca deve ser negativo
        if ($newAvailableFloat < 0) {
            throw new UserFacingException('A quantidade solicitada excede o estoque disponível.');
        }

        // Atualiza a quantidade disponível. 
        $item->setQuantityAvailable($newAvailableFloat); 
        
        // Define a disponibilidade baseada no mínimo.
        $minQuantity = (float) $item->getMinQuantity(); 

        if ($newAvailableFloat < $minQuantity) {
            // O estoque restante é menor que o mínimo selecionável, então indisponibiliza.
            $item->setIsAvailable(false);
            $this->em->persist($item);
        }
    }

    /**
     * Remove um item de um pedido:
     * - devolve a quantidade ao estoque,
     * - remove o item da coleção do pedido,
     * - persiste as alterações de forma atômica.
     *
     * @throws UserFacingException Se o item não estiver associado a um pedido ou se ocorrer falha de persistência.
     */
    public function removeItemFromOrder(OrderItem $item): void
    {
        $order = $item->getOrder();

        if (!$order) {
            throw new UserFacingException(
                "Não foi possível remover o item. O item não está associado a nenhum pedido."
            );
        }

        if ($item->getQuantity() <= 0) {
            throw new UserFacingException(
                "Não foi possível remover o item. A quantidade associada é inválida."
            );
        }

        if (!$order->getStatus()->isDraft()) {
            throw new UserFacingException('O pedido já foi confirmado e não pode mais ser alterado.');
        }

        try {
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($item, $order) {
                // Devolver a quantidade ao estoque
                $this->increaseStock($item->getBookableItem(), $item->getQuantity(), $em);

                // Remover o item da coleção do pedido
                $order->removeItem($item);

                // Remover a entidade OrderItem e persistir Order
                $em->remove($item);
                $em->persist($order);

                $em->flush();
            });

        } catch (\Throwable $e) {
            $this->logger->error('Erro ao remover item do pedido', [
                'itemId'   => $item->getId(),
                'orderId'  => $order->getId() ?? null,
                'quantity' => $item->getQuantity(),
                'exception' => $e,
            ]);

            throw new UserFacingException(
                "Não foi possível finalizar a remoção do item. Tente novamente mais tarde.",
                0,
                $e
            );
        }
    }

    /**
     * Aumenta o estoque de um item reservável (BookableItem).
     */
    private function increaseStock(BookableItem $item, float $quantity, EntityManagerInterface $em): void
    {
        $newAvailable = $item->getQuantityAvailable() + $quantity;
        $item->setQuantityAvailable($newAvailable);
        $em->persist($item);
    }

    /**
     * Retorna a contagem de itens em um pedido (Order) para um dado catálogo e status.
     *
     * @param Catalog $catalog O catálogo ao qual o pedido pertence.
     * @param OrderStatus $status O status do pedido a ser buscado (ex: DRAFT, PENDING_PAYMENT).
     * @return int O número de itens no pedido.
     */
    public function getOrderItemsCount(Catalog $catalog, OrderStatus $status): int
    {
        $order = $this->getOrder($catalog, $status, false);
        if (!$order) {
            return 0;
        }

        return $order->getItems()->count();
    }
}