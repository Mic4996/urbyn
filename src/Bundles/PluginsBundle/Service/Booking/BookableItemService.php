<?php

namespace App\Bundles\PluginsBundle\Service\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\BookableItemColor;
use App\Bundles\PluginsBundle\Entity\Booking\BookableItemSize;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\File\Booking\Item\ImageConfiguration;
use App\Bundles\PluginsBundle\File\Booking\Item\ImageManager;
use App\Bundles\PluginsBundle\Repository\Booking\CatalogRepository;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Support\UI\Toast;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\Exception\ExtensionFileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;

class BookableItemService {

    public function __construct(
        private readonly ImageConfiguration $imageConfig,
        private readonly ImageManager $imageManager,
        private readonly FlashBagInterface $flashBag,
        private readonly EntityManagerInterface $em,
        private readonly CatalogRepository $catalogRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function getItemsByWorkspaceProfile(WorkspaceProfileInterface $workspaceProfile): Collection
    {
        $catalog = $this->getCatalog($workspaceProfile);
        return $catalog->getItems();
    }

    public function deleteItem(BookableItem $item): void
    {
        $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($item) {
            // Remover a imagem associada, se existir
            if ($item->getImagePath()) {
                $this->imageManager->deleteFile($item->getImagePath());
            }

            $em->remove($item);
        });
    }

    public function updateItem(FormInterface $form, Request $request, BookableItem $item): void 
    {
        try {
            $this->processValidForm($item, $form, $request);
        } catch (\Throwable $e) {
            $this->handleProcessingError($e);
            throw $e;
        }
    }

    public function createItem(FormInterface $form, Request $request, WorkspaceProfileInterface $workspaceProfile): void 
    {
        try {

            $catalog = $this->getCatalog($workspaceProfile);
            $item = (new BookableItem())
                   ->setCatalog($catalog);

            $this->processValidForm($item, $form, $request);
        } catch (\Throwable $e) {
            $this->handleProcessingError($e);
        }
    }

    private function processValidForm(BookableItem $item, FormInterface $form, Request $request): void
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

        $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($item, $form) {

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
            $item->setDeliveryFee($form->get('deliveryFee')->getData());
            $item->setIsAvailable($form->get('isAvailable')->getData());
            $item->setPickupDeliverySchedule($form->get('pickupDeliverySchedule')->getData());

            $catalog = $item->getCatalog();
            $settings = $catalog->getSettings();

            // Processar Coleção de Cores
            if ($settings->getHasColors()) {
                // Lidar com cores existentes que foram removidas
                $existingColors = $item->getColors()->toArray();
                foreach ($existingColors as $existingColor) {
                    if (!$form->get('colors')->getData()->contains($existingColor)) {
                        $em->remove($existingColor);
                    }
                }
                
                // Adicionar novos itens do formulário
                /** @var BookableItemColor $color */
                foreach ($form->get('colors')->getData() as $color) {
                    $color->setItem($item);
                }

            } else {
                // Se hasColors for falso, remover todas as cores existentes
                foreach ($item->getColors() as $color) {
                    $em->remove($color);
                }
                $item->getColors()->clear();
            }

            // Processar Coleção de Tamanhos
            if ($settings->getHasSizes()) {
                // Lidar com tamanhos existentes que foram removidos
                $existingSizes = $item->getSizes()->toArray();
                foreach ($existingSizes as $existingSize) {
                    if (!$form->get('sizes')->getData()->contains($existingSize)) {
                        $em->remove($existingSize);
                    }
                }

                // Adicionar novos itens do formulário
                /** @var BookableItemSize $size */
                foreach ($form->get('sizes')->getData() as $size) {
                    $size->setItem($item);
                }

            } else {
                // Se hasSizes for falso, remover todos os tamanhos existentes
                foreach ($item->getSizes() as $size) {
                    $em->remove($size);
                }
                $item->getSizes()->clear();
            }
            
            $em->persist($item);
        });
    }

    private function processFileUpload(BookableItem $item, UploadedFile $uploadedFile, Request $request): void
    {
        $this->validateFile($uploadedFile);

        $cropData = $this->extractCropData($request);
        $finalFilePath = $this->imageManager->saveCroppedImage($uploadedFile, $cropData);
        $this->updateImage($item, $finalFilePath);
    }

    private function updateImage(BookableItem $item, string $filePath): void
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

    private function handleProcessingError(\Throwable $e): void
    {
        $this->logger->error('Erro ao processar o formulario de item reservável', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        $userMessage = $e instanceof ExtensionFileException 
            ? 'Tipo de arquivo não suportado.' 
            : 'Ocorreu um erro ao processar os dados do formulario. Por favor, tente novamente.';

        $this->flashBag->add(Toast::ERROR, $userMessage);
    }

    private function getCatalog(WorkspaceProfileInterface $workspaceProfile): Catalog
    {
       $catalog = $this->catalogRepository->findOneBy([
        'workspace' => $workspaceProfile
       ]);
       if (!$catalog) {
           $catalog = (new Catalog())
                      ->setWorkspace($workspaceProfile);
           $this->em->persist($catalog);
       }
       return $catalog;         
    }
}