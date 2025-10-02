<?php

namespace App\Bundles\PluginsBundle\Service\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\Order;
use App\Bundles\PluginsBundle\Entity\Booking\OrderItem;
use App\Bundles\PluginsBundle\Enum\Booking\BookingOrderStatus;
use App\Bundles\PluginsBundle\Repository\Booking\BookableItemRepository;
use App\Bundles\PluginsBundle\Repository\Booking\CatalogRepository;
use App\Bundles\PluginsBundle\Repository\Booking\OrderRepository;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Context\UserContext;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use NumberFormatter;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;

class BookingOrderService
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly UserContext $userContext,
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em
    ) {}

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
        // Se a string contiver pontos, mas nenhuma vírgula, assume-se que o ponto é o decimal
        // e o substitui por vírgula (o formato esperado pelo NumberFormatter pt_BR).
        // Ex: "0.5" vira "0,5"
        if (str_contains($cleanedString, '.') && !str_contains($cleanedString, ',')) {
            $cleanedString = str_replace('.', ',', $cleanedString);
        }
        
        // Tenta parsear a string limpa e padronizada.
        $formatter = new NumberFormatter('pt_BR', NumberFormatter::DECIMAL);
        $parsedQuantity = $formatter->parse($cleanedString);

        if ($parsedQuantity === false) {
            throw new UserFacingException('Quantidade inválida. Por favor, insira um número válido (ex: 7 ou 0,500).');
        }
        
        return (float) $parsedQuantity;
    }

    /**
     * Deduz a quantidade do estoque do item e atualiza sua disponibilidade.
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

        // 1. Atualiza a quantidade disponível (armazenada como string)
        //$item->setQuantityAvailable(number_format($newAvailableFloat, 3, '.', '')); 
        $item->setQuantityAvailable($newAvailableFloat); 
        
        // 2. Define a disponibilidade baseada no mínimo.
        // Lembre-se que getMinQuantity() já retorna float para UnitType::UNIT, 
        // ou a string/float original. Vamos usar (float) para garantir a comparação.
        $minQuantity = (float) $item->getMinQuantity(); 

        if ($newAvailableFloat < $minQuantity) {
            // O estoque restante é menor que o mínimo selecionável, então indisponibiliza.
            $item->setIsAvailable(false);
        } else {
            // Garante que o item esteja marcado como disponível se o estoque for suficiente.
            $item->setIsAvailable(true); 
        }
        
        $this->em->persist($item);
    }

    private function defineColorAndSize(
        BookableItem $bookableItem, 
        OrderItem $orderItem, 
        FormInterface $form, 
        Catalog $catalog
    ): void {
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
                throw new UserFacingException('A cor selecionada não é válida para este item.');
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
                throw new UserFacingException('O tamanho selecionado não é válido para este item.');
            }
            
            $orderItem->setBookableItemSize($selectedSize);
        }
    }

    public function inDraftOrder(BookableItem $bookableItem, Catalog $catalog): bool
    {
        $order = $this->getDraftOrder($catalog);
        if (!$order) {
            return false;
        }

        // Verifica se o item existe na coleção de OrderItems.
        return $order->getItems()->exists(function($key, $orderItem) use ($bookableItem) {
            /** @var OrderItem $orderItem */
            return $orderItem->getBookableItem()->getId() === $bookableItem->getId();
        });
    }

    public function addItem(FormInterface $form, BookableItem $bookableItem, Catalog $catalog, WorkspaceProfileInterface $workspaceProfile): void
    {
        // Verificar se o item está disponível no catálogo
        if ($bookableItem->getCatalog() !== $catalog) {
            throw new UserFacingException('Item reservável não pertence a este catálogo.');
        }

       if(!$bookableItem->isAvailable() && !$this->inDraftOrder($bookableItem, $catalog)){ 
           throw new UserFacingException('Este item não está mais disponível para reserva.');
       }

        $order = $this->getDraftOrder($catalog);
        if ($order === null) {
            throw new UserFacingException('Usuário não autenticado.');
        }

        // O wrapInTransaction aceita um closure que recebe o EntityManager
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($form, $bookableItem, $order, $catalog) {

            // 1. Verifica se o item já está na lista e se estiver, atualiza
            $existingOrderItem = $order->getItems()->filter(function ($item) use ($bookableItem) {
                // OBSERVAÇÃO: A cor e o tamanho também deveriam ser verificados aqui
                return $item->getBookableItem()->getId() === $bookableItem->getId();
            })->first();

            // Obtém a quantidade do formulário (que já deve ser um float válido)
            $newQuantity = $this->getDesiredQuantity($form);
            // Converte para a string padrão (ponto decimal) para persistência
            //$desiredQuantityString = number_format($newQuantity, 3, '.', '');

            // Variável para rastrear a diferença líquida no estoque.
            $stockDelta = 0.0;
            if ($existingOrderItem) {

                $currentQuantityFloat = (float) $existingOrderItem->getQuantity();
                
                // 1. Calcula a diferença que será dada baixa no estoque.
                // Se a nova quantidade for 10 e a antiga 5, a diferença é 5.
                $stockDelta = $newQuantity - $currentQuantityFloat;

                //$newQuantity = $existingOrderItem->getQuantity() + $newQuantityData;
                
                if ($newQuantity > $bookableItem->getMaxQuantity()) {
                    throw new UserFacingException('A quantidade total excede a quantidade máxima permitida para este item.');
                }
                
                $existingOrderItem->setQuantity($newQuantity);
                // Define a cor e o tamanho usando o novo método
                $this->defineColorAndSize($bookableItem, $existingOrderItem, $form, $catalog);
                $existingOrderItem->setUnitPrice($bookableItem->getUnitAmount());

                // PERSISTÊNCIA: A chamada a $em->persist($existingOrderItem) é opcional aqui
                // pois se a entidade veio do Doctrine, ela já está sendo "gerenciada" (managed).
                // Apenas para garantir, vamos deixá-la explícita, embora $em->flush() no final já pegaria a mudança.
                $em->persist($existingOrderItem); 
                
            } else {
                $orderItem = new OrderItem();
                $orderItem->setBookableItem($bookableItem);
                $orderItem->setQuantity($newQuantity);
                // Define a cor e o tamanho usando o novo método
                $this->defineColorAndSize($bookableItem, $orderItem, $form, $catalog);
                $orderItem->setUnitPrice($bookableItem->getUnitAmount());
                // $orderItem->setOrder($order); // O order->addItem() já faz isso
                $stockDelta = $newQuantity;

                if ($orderItem->getQuantity() > $bookableItem->getMaxQuantity()) {
                    throw new UserFacingException('A quantidade excede a quantidade máxima permitida para este item.');
                }

                // PERSISTÊNCIA: Persiste o novo item e o adiciona à ordem
                $em->persist($orderItem);
                $order->addItem($orderItem);
            }

            // 3. ATUALIZAÇÃO DO ESTOQUE (Se $stockDelta for maior que zero, é uma baixa)
            if ($stockDelta !== 0.0) {
                // Passamos a variação (diferença) para o método de estoque
                $this->updateStock($bookableItem, $stockDelta);
            }

            // Não é necessário um $em->persist($order) se ele já foi buscado.
            // O Doctrine fará o FLUSH das alterações pendentes (como o novo OrderItem e a atualização da quantidade).
            // OBSERVAÇÃO: O wrapInTransaction já executa o FLUSH no final do closure se nenhuma exceção for lançada.
        });
        
        // Agora o código continua aqui, sabendo que as operações foram commitadas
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

        // Ativa disponibilidade se estoque >= mínimo
        $item->setIsAvailable($newAvailable >= (float)$item->getMinQuantity());

        $em->persist($item);
    }

    /**
     * Finaliza o processo de checkout, atualizando o status do Order para PENDING_PAYMENT.
     *
     * @param Order $order O objeto Order a ser finalizado.
     * @return Order
     */
    public function finalizeOrder(Order $order): Order
    {
        if ($order->getStatus() !== BookingOrderStatus::DRAFT) {
            // Lança uma exceção se a Order não estiver no estado DRAFT
            throw new \LogicException('O pedido não está em estado de rascunho e não pode ser finalizado.');
        }

        // 1. Define o novo status: Aguardando Pagamento
        $order->setStatus(BookingOrderStatus::PENDING);

        // 2. Persiste as alterações (incluindo deliveryType, paymentMethod, notes do Controller)
        $this->em->flush();

        return $order;
    }


    public function getDraftOrderItemsCount(Catalog $catalog): int
    {
        $order = $this->getDraftOrder($catalog);
        if (!$order) {
            return 0;
        }

        return $order->getItems()->count();
    }

    public function getDraftOrder(Catalog $catalog): ?Order
    {
        $user = $this->userContext->getUser();
        if ($user === null){
            return null;
        }

        $order = $this->orderRepository->findOneBy([
            'status' => BookingOrderStatus::DRAFT,
            'user' => $user,
            'catalog' => $catalog
        ]);

        if (!$order) {
            $order = (new Order())
                      ->setStatus(BookingOrderStatus::DRAFT)
                      ->setCatalog($catalog)
                      ->setUser($user);
            $this->em->persist($order);
        }

        return $order;
    }

}