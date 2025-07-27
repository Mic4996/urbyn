<?php

namespace App\Bundles\AppPanelBundle\Controller\ProductCatalog;

use App\Bundles\AppPanelBundle\Builder\ProductDetailsPageBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted("ROLE_ADMIN", statusCode:404, message:"Page not found")]
class ProductDetailsController extends AbstractController
{
    #[Route('/product-catalog/product-details/{productId}', name: 'catalog_product_details', requirements: ['productId' => '^prod_[A-Za-z0-9_-]+$'], methods: ['GET', 'POST'])]
    public function productDetails(string $productId, ProductDetailsPageBuilder $builder, Request $request): Response
    {
        return $builder->build($request, [
            "productId" => $productId
        ]);
    }
}
