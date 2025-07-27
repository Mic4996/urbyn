<?php
namespace App\Bundles\AppPanelBundle\Controller\ProductCatalog;

use App\Bundles\AppPanelBundle\Service\ProductCatalog\CatalogService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted("ROLE_ADMIN", statusCode:404, message:"Page not found")]
class ProductCatalogController extends AbstractController
{
    #[Route('/product-catalog', name: 'product_catalog')]
    public function __invoke(CatalogService $catalogService): Response
    {
        return $this->render('@AppPanel/product_catalog/index.html.twig',[
            "products" => $catalogService->getAllProducts()
        ]);
    }
}
