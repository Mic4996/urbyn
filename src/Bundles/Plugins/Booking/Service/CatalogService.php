<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Bundles\Plugins\Booking\File\Item\ImageManager;
use App\Bundles\Plugins\Booking\Repository\ItemRepository;
use App\Bundles\Core\Dto\Platform\{ShortcutItem};
use App\Bundles\Plugins\Booking\Event\BeforeCatalogItemDeletedEvent;
use App\Bundles\Plugins\Booking\Event\BeforeCatalogItemUpdatedEvent;
use App\Bundles\Plugins\Booking\Repository\CategoryRepository;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Helper\RequestHelper;
use App\Repository\AbstractOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;

class CatalogService
{
    public function __construct(
        private readonly ImageManager $imageManager,
        private readonly AbstractOrderRepository $orderRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly ItemRepository $itemRepository,
        private readonly RouterInterface $router,
        private readonly EventDispatcherInterface $dispatcher,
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
    public function getOrder(Catalog $catalog, int $id): ?AbstractOrder
    {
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
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($item) {
                $this->dispatcher->dispatch(new BeforeCatalogItemDeletedEvent($item), BeforeCatalogItemDeletedEvent::NAME);
                // Remover a imagem associada, se existir
                if ($item->getImagePath()) {
                    $this->imageManager->deleteFile($item->getImagePath());
                }
                $em->remove($item);
                $em->flush();
            });
        } catch (UserFacingException $e) {
            throw $e;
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
                // Veto de Atualização (valida se o estado pretendido é lícito)
                $this->dispatcher->dispatch(new BeforeCatalogItemUpdatedEvent($item), BeforeCatalogItemUpdatedEvent::NAME);
                
                $em->flush();
            });
        } catch (UserFacingException $e) {
            throw $e;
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
            /** @var Item $item */
            $item = $form->getData(); 
            $item->setCatalog($catalog);

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($item, $form, $request) {
                // Persistir o item ANTES de processar as coleções garante que ele tenha um ID
                // ou que o Doctrine mapeie a relação corretamente.
                $em->persist($item); 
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
            $cropData = $this->extractCropData($request);
            $finalFilePath = $this->imageManager->saveCroppedImage($uploadedFile, $cropData);
            $this->updateImage($item, $finalFilePath);
        } elseif ($form->get('delete_image')->getData()) {
            if ($item->getImagePath()) {
                $this->imageManager->deleteFile($item->getImagePath());
            }
            $item->setImagePath(null);
        }

        $this->em->persist($item);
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

    /**
     * Retorna uma lista paginada de itens e os dados de paginação.
     *
     * @param ?Catalog $catalog
     * @param Request $request
     * @param ?bool $isAvailable
     * @param ?ShoppingList $list 
     * @param ?string $searchQuery NOVO: Termo de busca opcional
     * @param ?int $categoryId Filtro de categoria opcional
     * @param bool $excludeFeatured Se verdadeiro, itens destacados serão excluídos dos resultados (usado para homepage)
     * @param ?User $currentUser O usuário atual para verificar favoritos
     * @return array{items: array<Item>, pagination: array}
     */
    public function getPaginatedItems(
        ?Catalog $catalog,
        Request $request,
        ?bool $isAvailable = true,
        ?ShoppingList $list = null,
        ?string $searchQuery = null,
        ?int $categoryId = null,
        bool $excludeFeatured = false,
        ?User $currentUser = null
    ): array {
        if ($catalog === null) {
            return [
                'items' => [],
                'pagination' => []
            ];
        }

        $pagination = RequestHelper::getPagination($request, 9); // Default 9 itens por página para catálogo
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];

        // Chama o repositório para obter os dados brutos.
        $result = $this->itemRepository->getPaginatedItems(
            $catalog,
            $list,
            $currentPage,
            $limitRows,
            $isAvailable,
            $searchQuery,
            $categoryId,
            $excludeFeatured,
            $currentUser
        );

        // Calcula o total de páginas e enriquece os dados de paginação.
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = (int) ceil($result['totalRows'] / $limitRows);

        // Junta os resultados
        return array_merge($result, ['pagination' => $pagination]);
    }

    public function getFeaturedCategoriesWithItems(Catalog $catalog, ?User $user = null): array
    {
        // Primeiro pegamos as categorias em destaque
        $categories = $this->getFeaturedCategories($catalog);

        foreach ($categories as $category) {
            // Buscamos os top 4 itens de cada categoria com a lógica de favorito
            // Usando o método que criamos anteriormente (getPaginatedItems)
            $result = $this->itemRepository->getPaginatedItems(
                catalog: $catalog,
                currentPage: 1,
                limitRows: 4,
                categoryId: $category->getId(),
                currentUser: $user
            );
            
            // Injetamos os itens processados (com isFavorited) na categoria
            $category->setItemsForDisplay($result['items']); 
        }

        return $categories;
    }

    public function getFeaturedCategories(Catalog $catalog): array
    {
        return $this->categoryRepository->findBy(
            ['featured' => true, 'catalog' => $catalog],
            ['name' => 'ASC']
        );
    }

    public function getItemsForShortcut(Catalog $catalog, int $limit = 3): array
    {
        $items = $this->itemRepository->getShortcutItems($catalog, $limit);

        return array_map(function (Item $item) use ($catalog) {
            return new ShortcutItem(
                title: $item->getName(),
                /* subtitle: $item->getDescription(),*/
                price: $item->getUnitAmount(),
                imageUrl: $item->getDisplayImage(),
                link: $this->router->generate('booking_client.catalog.show', [
                    'workspace_profile_slug' => $catalog->getBooking()->getWorkspace()->getSlug(),
                    'slug' => $item->getSlug()
                ]),
                colors: [],
                sizes: []
            );
        }, $items);
    }
}
