<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Entity\Category;
use App\Bundles\Plugins\Booking\File\Category\ImageManager;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;

class CategoryService
{
    public function __construct(
        private readonly ImageManager $imageManager,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Remove a categoria e seus arquivos físicos.
     */
    public function deleteCategory(Category $category): void
    {
        try {
            $filesToDelete = array_filter([
                $category->getIconPath(),
                $category->getBannerPath()
            ]);

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($category) {
                $em->remove($category);
                $em->flush();
            });

            foreach ($filesToDelete as $path) {
                $this->imageManager->deleteFile($path);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao remover categoria', ['id' => $category->getId(), 'error' => $e->getMessage()]);
            throw new UserFacingException('Não foi possível excluir a categoria.');
        }
    }

    /**
     * Criação inicial da categoria (Trata dados básicos + Ícone).
     */
    public function addCategory(Catalog $catalog, FormInterface $form, Request $request): void
    {
        try {
            /** @var Category $category */
            $category = $form->getData();
            $category->setCatalog($catalog);

            $this->em->wrapInTransaction(function () use ($category, $form, $request) {
                $this->handleIconProcessing($category, $form, $request);
                $this->em->persist($category);
            });
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao adicionar categoria', ['error' => $e->getMessage()]);
            throw new UserFacingException('Não foi possível adicionar a categoria.', previous: $e);
        }
    }

    /**
     * Atualização de dados gerais e ícone.
     */
    public function updateCategory(Category $category, FormInterface $form, Request $request): void
    {
        try {
            $this->em->wrapInTransaction(function () use ($category, $form, $request) {
                $this->handleIconProcessing($category, $form, $request);
                $this->em->persist($category);
            });
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao atualizar categoria', ['id' => $category->getId(), 'error' => $e->getMessage()]);
            throw new UserFacingException('Erro ao atualizar os dados da categoria.', previous: $e);
        }
    }

    /**
     * Lógica isolada para o Banner (Usada na rota /{id}/banner).
     */
    public function updateBanner(Category $category, FormInterface $form, Request $request): void
    {
        try {
            $this->em->wrapInTransaction(function () use ($category, $form, $request) {
                // Processa o upload/delete do banner
                $this->handleBannerProcessing($category, $form, $request);
                
                // O bannerLink é mapeado automaticamente pelo Form, mas garantimos o persist
                $this->em->persist($category);
            });
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao atualizar banner da categoria', ['id' => $category->getId(), 'error' => $e->getMessage()]);
            throw new UserFacingException('Erro ao atualizar o banner.');
        }
    }

    // --- Lógicas Privadas Segmentadas ---

    private function handleIconProcessing(Category $category, FormInterface $form, Request $request): void
    {
        /** @var UploadedFile|null $file */
        $file = $form->get('iconFile')->getData();
        $shouldDelete = $form->has('delete_icon') && $form->get('delete_icon')->getData();

        if ($file instanceof UploadedFile) {
            $newPath = $this->imageManager->saveCroppedImage($file, $this->extractCropData($request));
            if ($category->getIconPath()) {
                $this->imageManager->deleteFile($category->getIconPath());
            }
            $category->setIconPath($newPath);
        } elseif ($shouldDelete) {
            if ($category->getIconPath()) {
                $this->imageManager->deleteFile($category->getIconPath());
            }
            $category->setIconPath(null);
        }
    }

    private function handleBannerProcessing(Category $category, FormInterface $form, Request $request): void
    {
        /** @var UploadedFile|null $file */
        $file = $form->get('bannerFile')->getData();
        $shouldDelete = $form->has('delete_banner') && $form->get('delete_banner')->getData();

        if ($file instanceof UploadedFile) {
            $newPath = $this->imageManager->saveCroppedImage($file, $this->extractCropData($request), 'banner_');
            if ($category->getBannerPath()) {
                $this->imageManager->deleteFile($category->getBannerPath());
            }
            $category->setBannerPath($newPath);
        } elseif ($shouldDelete) {
            if ($category->getBannerPath()) {
                $this->imageManager->deleteFile($category->getBannerPath());
            }
            $category->setBannerPath(null);
        }
    }

    /**
     * Extrai os dados de crop sem prefixos.
     */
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
}