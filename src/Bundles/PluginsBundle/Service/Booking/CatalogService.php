<?php

namespace App\Bundles\PluginsBundle\Service\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookingPluginSettings;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Repository\Booking\BookableItemRepository;
use App\Bundles\PluginsBundle\Repository\Booking\CatalogRepository;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Helper\RequestHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

class CatalogService
{
    public function __construct(
        private readonly CatalogRepository $catalogRepository,
        private readonly BookableItemRepository $bookableItemRepository,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Retorna uma lista paginada de itens e os dados de paginação.
     *
     * @param Catalog $catalog
     * @param Request $request
     * @return array{items: array<BookableItem>, pagination: array}
     */
    public function getPaginatedItems(Catalog $catalog, Request $request): array
    {
        $pagination = RequestHelper::getPagination($request);
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];
        
        // Chama o repositório para obter os dados brutos.
        $result = $this->bookableItemRepository->getPaginatedItems($catalog, $currentPage, $limitRows);

        // Calcula o total de páginas e enriquece os dados de paginação.
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = (int) ceil($result['totalRows'] / $limitRows);

        // Junta os resultados dos tickets com os metadados de paginação e retorna.
        return array_merge($result, ['pagination' => $pagination]);
    }

    public function getCatalog(WorkspaceProfileInterface $workspaceProfile): Catalog
    {
       $catalog = $this->catalogRepository->findOneBy([
        'workspace' => $workspaceProfile
       ]);

       if (!$catalog) {
            return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($workspaceProfile) {
                $catalog = (new Catalog())
                            ->setWorkspace($workspaceProfile);
                $em->persist($catalog);
                return $catalog;
            });
       }
       return $catalog;         
    }

    // função para obter items paginados apartir do catalog
    //public function getItemsPaginated(Cata)

    public function saveSettings(BookingPluginSettings $settings, WorkspaceProfileInterface $workspaceProfile): void
    {
        $catalog = $this->getCatalog($workspaceProfile);
        if ($catalog->getSettings() === null){
            $settings->setCatalog($catalog);
        }
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($settings) {
            $em->persist($settings);
        });
    }
}