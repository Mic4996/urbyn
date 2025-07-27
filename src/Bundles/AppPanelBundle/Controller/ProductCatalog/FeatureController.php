<?php

namespace App\Bundles\AppPanelBundle\Controller\ProductCatalog;

use App\Bundles\AppPanelBundle\Service\ProductCatalog\FeatureService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted("ROLE_ADMIN", statusCode:404, message:"Page not found")]
class FeatureController extends AbstractController
{
    public function __construct(
        private FeatureService $featureService
    ) {}

    #[Route('/product-catalog/features', name: 'product_catalog_features', methods:["GET"])]
    public function features(): Response {

        return $this->render('@AppPanel/product_catalog/features.html.twig',[
            "features" => $this->featureService->getAllFeatures()
        ]);
    }
}