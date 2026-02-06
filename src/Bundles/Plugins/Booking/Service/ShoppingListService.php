<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Bundles\Plugins\Booking\Entity\ShoppingListItem;
use App\Bundles\Plugins\Booking\Repository\ShoppingListItemRepository;
use App\Bundles\Plugins\Booking\Repository\ShoppingListRepository;
use App\Exception\UserFacingException;
use App\Provider\UserProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormInterface;

class ShoppingListService
{
    private array $cachedLists = [];

    public function __construct(
        private readonly UserProvider $userProvider,
        private readonly ShoppingListRepository $shoppingListRepository,
        private readonly ShoppingListItemRepository $shoppingListItemRepository,
        private readonly EntityManagerInterface $em,
        private readonly ShoppingListManager $manager
    ) {}

    /**
     * Obtem a lista de compras de um usuario logado ou não
     */
    public function getShoppingList(Booking $booking): ?ShoppingList
    {
        $cacheKey = $this->getCacheKey($booking);

        if (array_key_exists($cacheKey, $this->cachedLists)) {
            return $this->cachedLists[$cacheKey];
        }
        
        /** @var ShoppingList|null $list */
        $list = $this->shoppingListRepository->findOneByUserOrSessionId(
            $booking,
            $this->userProvider->getUser(),
            $this->userProvider->getGuestId()
        );

        return $this->cachedLists[$cacheKey] = $list;
    }

    private function createShoppingList(Booking $booking): ShoppingList
    {
        // Tenta obter a lista existente (já usa o cache interno do getShoppingList)
        $shoppingList = $this->getShoppingList($booking);
        
        if ($shoppingList) {
            return $shoppingList;
        }

        // Criação
        $user = $this->userProvider->getUser();
        $sessionId = $this->userProvider->getGuestId();

        $shoppingList = (new ShoppingList())
            ->setBooking($booking)
            ->setCustomer($user) // O setter pode aceitar null internamente
            ->setSessionId($user ? null : $sessionId);

        // Persistência
        $this->em->persist($shoppingList);
        $this->em->flush();

        return $this->cachedLists[$this->getCacheKey($booking)] = $shoppingList;
    }

    /**
     * Centraliza a geração da chave para evitar "Cache Miss" por erro de digitação.
     */
    private function getCacheKey(Booking $booking): string
    {
        $user = $this->userProvider->getUser();
        
        return sprintf(
            'list_%s_%s_%s',
            $booking->getId(),
            $user ? $user->getId() : 'guest',
            $this->userProvider->getGuestId()
        );
    }

    /**
     * Obtem o numero de itens na lista de compras atual
     */
    public function getItemsCount(Booking $booking): int
    {
        $list = $this->getShoppingList($booking);
        return $list ? $list->getItems()->count() : 0;
    }

    // Verifica se um item ja esta na lista de compras
    private function inList(Item $item, ShoppingList $list): bool {
        return $list->getItems()->exists(function($key, $listItem) use ($item) {
            /** @var ShoppingListItem $listItem */
            return $listItem->getItem()->getId() === $item->getId();
        });
    }

    /**
     * Validar se o item não pertencer ao catálogo, não estiver disponível,
     * ou se não pertence a lista atual do usuario.
     */
    private function validateItemBelongsToCatalog(Item $item, Catalog $catalog, ShoppingList $shoppingList): void
    {
        if ($item->getCatalog() !== $catalog) {
            throw new UserFacingException('O item não pertence a este catálogo.');
        }

        if(!$item->isAvailable() && !$this->inList($item, $shoppingList)){ 
            throw new UserFacingException('Este item não está mais disponível.');
        }
    }

    public function addItem(
        FormInterface $form, 
        Item $item, 
        Catalog $catalog
        ): void {

        $booking = $catalog->getBooking();

        // Obter a Lista
        $list = $this->getShoppingList($booking) ?? $this->createShoppingList($booking);

        // Validações Básicas (Guards)
        $this->validateItemBelongsToCatalog($item, $catalog, $list);

        // Adiciona via Manager
        $this->manager->addItemToList($booking, $list, $item, $form);
    }

    public function removeItem(ShoppingListItem $item, Booking $booking): void
    {
        // Validação de segurança
        if ($item->getShoppingList()->getBooking() !== $booking) {
            throw new UserFacingException('Este item não pertence à sua lista de reserva.');
        }

        $this->manager->removeItemFromList($item);
    }

    /**
     * Atualiza um item existente na lista (Quantidade, Cor, Tamanho)
     */
    public function updateItem(
        FormInterface $form,
        ShoppingListItem $listItem,
        Booking $booking
    ): void {
        $this->manager->addItemToList(
            $booking, 
            $listItem->getShoppingList(), 
            $listItem->getItem(), 
            $form
        );
    }

    // Verificar se um item esta em uma lista
    public function isItemInAnyList(Item $item, Booking $booking): bool
    {
        return $this->shoppingListItemRepository->isItemInAnyList($item, $booking);
    }
    
}