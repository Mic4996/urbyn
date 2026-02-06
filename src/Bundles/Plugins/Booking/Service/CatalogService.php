<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Entity\ItemColor;
use App\Bundles\Plugins\Booking\Entity\ItemSize;
use App\Bundles\Plugins\Booking\Repository\CatalogRepository;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Bundles\Plugins\Booking\File\Item\ImageConfiguration;
use App\Bundles\Plugins\Booking\File\Item\ImageManager;
use App\Bundles\Plugins\Booking\Repository\ItemRepository;
use App\Entity\Abstracts\AbstractOrder;
use App\Exception\UserFacingException;
use App\Helper\RequestHelper;
use App\Repository\AbstractOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\Exception\ExtensionFileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;

class CatalogService
{
    public function __construct(
        private readonly ImageConfiguration $imageConfig,
        private readonly ImageManager $imageManager,
        private readonly CatalogRepository $catalogRepository,
        private readonly AbstractOrderRepository $orderRepository,
        private readonly ItemRepository $itemRepository,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Retorna um pedido específico de um catálogo, filtrando pelo ID do pedido e pelo workspace do catálogo.
     *
     * @param Catalog $catalog O catálogo ao qual o pedido pertence.
     * @param int $id O ID do pedido a ser encontrado.
     * @return AbstractOrder|null O pedido encontrado ou null se não for encontrado.
     */
    public function getOrder(Catalog $catalog, int $id): ?AbstractOrder {
        return $this->orderRepository->findOneBy([
            'id' => $id,
            'seller' => $catalog->getBooking()->getWorkspace()
        ]);
    }

    /**
     * Retorna uma lista paginada de pedidos e os dados de paginação.
     *
     * @param Catalog $catalog
     * @param Request $request
     * @return array{orders: array<AbstractOrder>, pagination: array}
     */
    public function getPaginatedOrders(Catalog $catalog, Request $request): array
    {
        $pagination = RequestHelper::getPagination($request);
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];
        
        // Chama o repositório para obter os dados brutos.
        $result = $this->orderRepository->getPaginatedOrders(
            $catalog->getBooking()->getWorkspace(),
            $currentPage, 
            $limitRows
        );

        // Calcula o total de páginas e enriquece os dados de paginação.
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = (int) ceil($result['totalRows'] / $limitRows);

        // Junta os resultados dos tickets com os metadados de paginação e retorna.
        return array_merge($result, ['pagination' => $pagination]);
    }

    /**
     * Remove um item reservável do catálogo.
     */
    public function deleteItem(Item $item): void
    {
        try {
            $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($item) {
                // Remover a imagem associada, se existir
                if ($item->getImagePath()) {
                    $this->imageManager->deleteFile($item->getImagePath());
                }
                $em->remove($item);
            });
        } catch (\Throwable $e) {
            // Logar erro
            $this->logger->error('Erro ao processar o formulario de item reservável ', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]); 
            throw new UserFacingException(
                message: 'Não foi possível remover o item do catálogo. Por favor, tente novamente.',
                previous: $e
            );
        }
    }

    /**
     * Atualiza um item reservável existente.
     */
    public function updateItem(FormInterface $form, Request $request, Item $item): void 
    {
        try {
           $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($item, $form, $request) {
                $this->processValidForm($item, $form, $request);
           });
        } catch (\Throwable $e) {
            // Logar erro
            $this->logger->error('Erro ao processar o formulario de item reservável', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]); 
            throw new UserFacingException(
                message: 'Não foi possível atualizar o item no catálogo. Por favor, tente novamente.',
                previous: $e
            );
        }
    }

    /**
     * Adiciona um novo item reservável ao catálogo.
     */
    public function addItem(Catalog $catalog, FormInterface $form, Request $request): void 
    {
        try {
           $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($catalog, $form, $request) {
                $item = (new Item())
                    ->setCatalog($catalog);

                $this->processValidForm($item, $form, $request);
           });
        } catch (\Throwable $e) {
            // Logar erro
            $this->logger->error('Erro ao processar o formulario de item reservável', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]); 
            throw new UserFacingException(
                message: 'Não foi possível adicionar o item ao catálogo. Por favor, tente novamente.',
                previous: $e
            );
        }
    }

    private function processValidForm(Item $item, FormInterface $form, Request $request): void
    {
        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $form->get('image')->getData();

        if ($uploadedFile instanceof UploadedFile) {
            $this->processFileUpload($item, $uploadedFile, $request);
        } elseif ($form->get('delete_image')->getData()) {
            if ($item->getImagePath()) {
               $this->imageManager->deleteFile($item->getImagePath());
            }
            $item->setImagePath(null);
        }

        // Atualizar restante dos campos apartir do formulario
        $item->setName($form->get('name')->getData());
        $item->setDescription($form->get('description')->getData());
        $item->setQuantityAvailable($form->get('quantityAvailable')->getData());
        $item->setMinQuantity($form->get('minQuantity')->getData());
        $item->setMaxQuantity($form->get('maxQuantity')->getData());
        $item->setUnitType($form->get('unitType')->getData());
        $item->setUnitAmount($form->get('unitAmount')->getData());
        $item->setIsAvailableForPickup($form->get('isAvailableForPickup')->getData());
        $item->setIsAvailableForDelivery($form->get('isAvailableForDelivery')->getData());
        $item->setIsAvailable($form->get('isAvailable')->getData());

        $catalog = $item->getCatalog();
        $settings = $catalog->getBooking();

        // Processar Coleção de Cores
        if ($settings->hasColors()) {
            // Lidar com cores existentes que foram removidas
            $existingColors = $item->getColors()->toArray();
            foreach ($existingColors as $existingColor) {
                if (!$form->get('colors')->getData()->contains($existingColor)) {
                    $this->em->remove($existingColor);
                }
            }
            
            // Adicionar novos itens do formulário
            /** @var ItemColor $color */
            foreach ($form->get('colors')->getData() as $color) {
                $color->setItem($item);
            }

        } else {
            // Se hasColors for falso, remover todas as cores existentes
            foreach ($item->getColors() as $color) {
                $this->em->remove($color);
            }
            $item->getColors()->clear();
        }

        // Processar Coleção de Tamanhos
        if ($settings->hasSizes()) {
            // Lidar com tamanhos existentes que foram removidos
            $existingSizes = $item->getSizes()->toArray();
            foreach ($existingSizes as $existingSize) {
                if (!$form->get('sizes')->getData()->contains($existingSize)) {
                    $this->em->remove($existingSize);
                }
            }

            // Adicionar novos itens do formulário
            /** @var ItemSize $size */
            foreach ($form->get('sizes')->getData() as $size) {
                $size->setItem($item);
            }

        } else {
            // Se hasSizes for falso, remover todos os tamanhos existentes
            foreach ($item->getSizes() as $size) {
                $this->em->remove($size);
            }
            $item->getSizes()->clear();
        }
        
        $this->em->persist($item);
    }

    private function processFileUpload(Item $item, UploadedFile $uploadedFile, Request $request): void
    {
        $this->validateFile($uploadedFile);

        $cropData = $this->extractCropData($request);
        $finalFilePath = $this->imageManager->saveCroppedImage($uploadedFile, $cropData);
        $this->updateImage($item, $finalFilePath);
    }

    private function updateImage(Item $item, string $filePath): void
    {
        // Remover a imagem antiga, se existir
        if ($item->getImagePath()) {
            $this->imageManager->deleteFile($item->getImagePath());
        }

        $item->setImagePath($filePath);
    }

    private function extractCropData(Request $request): array
    {
        $requiredFields = ['topLeftX', 'topLeftY', 'bottomRightX', 'bottomRightY', 'zoom', 'width', 'height'];
        $cropData = [];

        foreach ($requiredFields as $field) {
            $value = $request->request->get($field);
            if ($value === null) {
                throw new \InvalidArgumentException(sprintf('Campo de recorte ausente: %s', $field));
            }
            $cropData[$field] = $value;
        }

        return $cropData;
    }

    private function validateFile(UploadedFile $file): void
    {
        if (!$this->isAllowedMimeType($file)) {
            $this->logger->error('Tentativa de upload de arquivo não permitido para um item reservável (Booking)', [
                'mimeType' => $file->getMimeType(),
                'allowedTypes' => $this->imageConfig->getFormats()
            ]);
            throw new ExtensionFileException('Tipo de arquivo não suportado.');
        }

        if ($file->getSize() > $this->imageConfig->getMaxSize()) {
            throw new \RuntimeException('O arquivo é muito grande. Tamanho máximo permitido: ' . $this->imageConfig->getMaxSizeText());
        }

        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Erro no upload do arquivo: ' . $file->getErrorMessage());
        }
    }

    private function isAllowedMimeType(UploadedFile $file): bool
    {
        $allowedTypes = is_string($this->imageConfig->getFormats()) 
            ? array_map('trim', explode(',', $this->imageConfig->getFormats()))
            : $this->imageConfig->getFormats();

        return in_array($file->getMimeType(), $allowedTypes, true);
    }

    /**
     * Retorna uma lista paginada de itens e os dados de paginação.
     *
     * @param ?Catalog $catalog
     * @param Request $request
     * @param ?bool $isAvailable
     * @param ?ShoppingList $list 
     * @param ?string $searchQuery NOVO: Termo de busca opcional
     * @return array{items: array<Item>, pagination: array}
     */
    public function getPaginatedItems(?Catalog $catalog, Request $request, ?bool $isAvailable = true, ?ShoppingList $list = null, ?string $searchQuery = null): array
    {
        if ($catalog === null) {
            return [
                'items' => [],
                'pagination' => []
            ];
        }
        
        $pagination = RequestHelper::getPagination($request);
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];
        
        // Chama o repositório para obter os dados brutos.
        $result = $this->itemRepository->getPaginatedItems(
            $catalog, 
            $list, 
            $currentPage, 
            $limitRows,
            $isAvailable,
            $searchQuery
        );

        // Calcula o total de páginas e enriquece os dados de paginação.
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = (int) ceil($result['totalRows'] / $limitRows);

        // Junta os resultados dos tickets com os metadados de paginação e retorna.
        return array_merge($result, ['pagination' => $pagination]);
    }

}