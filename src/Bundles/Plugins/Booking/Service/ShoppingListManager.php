<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Core\Service\Platform\QuantityProcessor;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Bundles\Plugins\Booking\Entity\ShoppingListItem;
use App\Bundles\Plugins\Booking\Event\BookingStockEvent;
use App\Enum\UnitType;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class ShoppingListManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly QuantityProcessor $quantityProcessor,
        private readonly EventDispatcherInterface $dispatcher
    ) {}

    public function removeItemFromList(ShoppingListItem $listItem): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($listItem) {
            $item = $listItem->getItem();
            $quantityToRestore = $listItem->getQuantity();

            // Remove o item da lista
            $em->remove($listItem);
            
            // Notifica o sistema de estoque para RESTAURAR o saldo (valor positivo)
            if ($quantityToRestore > 0) {
                $this->dispatcher->dispatch(
                    new BookingStockEvent($item->getId(),  $quantityToRestore)
                );
            }
        });
    }

    public function addItemToList(Booking $booking, ShoppingList $list, Item $item, FormInterface $form): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($booking, $list, $item, $form) {

            // Verifica se o item já está na lista
            $existingItem = $this->getItem($item, $list);

            // Tipo de item
            $unitType = $item->getUnitType();
            $typeLabel = $unitType->isKilogram() ? ' kg' : ' un';

            // Obtém a quantidade do formulário
            $newQuantity = $this->getDesiredQuantity($form, $unitType);
            $isCustomQuantity = $form->get('quantity')->getData() === 'custom';

            // Variável para rastrear a diferença líquida no estoque.
            $stockDelta = 0.0; 
            if ($existingItem) {

                $currentQuantity = $existingItem->getQuantity();

                // Calcula a diferença que será dada baixa no estoque.
                // Se a nova quantidade for 10 e a antiga 5, a diferença é 5.
                $stockDelta = $newQuantity - $currentQuantity;

                // Validar o minimo
                if ($newQuantity < $item->getMinQuantity()) {
                    $formattedMin = $this->quantityProcessor->formatFromInteger(
                        $item->getMinQuantity(), 
                        $item->getUnitType()
                    );
                    throw new UserFacingException("Ops! No momento o pedido mínimo para este item é de " . $formattedMin . $typeLabel . ".");
                }

                // Validar o maximo
                if ($newQuantity > $item->getEffectiveMaxQuantity()) {
                    $formattedMax = $this->quantityProcessor->formatFromInteger(
                        $item->getEffectiveMaxQuantity(), 
                        $item->getUnitType()
                    );
                    throw new UserFacingException("Ops! No momento só temos " . $formattedMax . $typeLabel . " disponíveis.");
                }

                // Atualiza a quantidade e o tipo de seleção do usuario
                $existingItem->setQuantity($newQuantity)
                     ->setCustomQuantity($isCustomQuantity);

                // Define as cores do item caso tenha
                $this->setItemColor($item, $existingItem, $form, $booking);
                // Define os tamanhos
                $this->setItemSize($item, $existingItem, $form, $booking);
                $em->persist($existingItem); 
            } else {

                // Validar o minimo
                if ($newQuantity < $item->getMinQuantity()) {
                    $formattedMin = $this->quantityProcessor->formatFromInteger(
                        $item->getMinQuantity(), 
                        $item->getUnitType()
                    );
                    throw new UserFacingException("Ops! No momento o pedido mínimo para este item é de " . $formattedMin . $typeLabel . ".");
                }

                // Validar o maximo
                if ($newQuantity > $item->getEffectiveMaxQuantity()) {
                    $formattedMax = $this->quantityProcessor->formatFromInteger(
                        $item->getEffectiveMaxQuantity(), 
                        $item->getUnitType()
                    );
                    throw new UserFacingException("Ops! No momento só temos " . $formattedMax . $typeLabel . " disponíveis.");
                }
                
                $stockDelta = $newQuantity;

                $listItem = (new ShoppingListItem())
                    ->setItem($item)
                    ->setQuantity($newQuantity)
                    ->setCustomQuantity($isCustomQuantity);

                // Define as cores do item caso tenha
                $this->setItemColor($item, $listItem, $form, $booking);
                // Define os tamanhos
                $this->setItemSize($item, $listItem, $form, $booking);

                $em->persist($listItem);
                $list->addItem($listItem);
            }

            // Se $stockDelta for maior que zero, é uma baixa.
            if ($stockDelta !== 0.0) {
                $this->dispatcher->dispatch(
                    new BookingStockEvent($item->getId(), -$stockDelta)
                );
            }
        }); 
    }

    private function getItem(Item $item, ShoppingList $list): ?ShoppingListItem 
    {
        $filtered = $list->getItems()->filter(function(ShoppingListItem $listItem) use ($item) {
            return $listItem->getItem()->getId() === $item->getId();
        });
        return $filtered->first() ?: null;
    }

    private function getDesiredQuantity(FormInterface $form, UnitType $unitType): int
    {
        $quantity = $form->get('quantity')->getData();
        
        if ($quantity === null) {
            throw new UserFacingException('Quantidade inválida.');
        }

        $quantityString = ($quantity === 'custom') 
            ? $form->get('customQuantity')->getData() 
            : (string) $quantity;

        $finalQuantity = $this->quantityProcessor->processToInteger($quantityString, $unitType);

        if ($finalQuantity <= 0) {
            throw new UserFacingException('A quantidade deve ser maior que zero.');
        }

        return $finalQuantity;
    }

    private function setItemColor(
        Item $item, 
        ShoppingListItem $listItem, 
        FormInterface $form, 
        Booking $booking
    ): void {

        if ($booking->hasColors() && !$item->getColors()->isEmpty()) {
            $colorField = $form->get('color');
            $selectedColor = $colorField->getData();

            if (!$selectedColor) {
                throw new UserFacingException('Por favor, selecione uma cor para o item.');
            }

            // Verifica se a cor selecionada realmente pertence ao item
            if (!$item->getColors()->contains($selectedColor)) {
                throw new UserFacingException('A cor selecionada não é válida.');
            }
            
            $listItem->setItemColor($selectedColor);
        }
    }

    private function setItemSize(
        Item $item, 
        ShoppingListItem $listItem, 
        FormInterface $form, 
        Booking $booking
    ): void {

        if ($booking->hasSizes() && !$item->getSizes()->isEmpty()) {
            $sizeField = $form->get('size');
            $selectedSize = $sizeField->getData();

            if (!$selectedSize) {
                throw new UserFacingException('Por favor, selecione um tamanho para o item.');
            }

            // Verifica se o tamanho selecionado realmente pertence ao item
            if (!$item->getSizes()->contains($selectedSize)) {
                throw new UserFacingException('O tamanho selecionado não é válido.');
            }
            
            $listItem->setItemSize($selectedSize);
        }
    }
}