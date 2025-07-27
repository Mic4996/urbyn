<?php

namespace App\Bundles\AppPanelBundle\Builder;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\AppPanelBundle\Service\ProductCatalog\CatalogService;
use App\Support\UI\Toast;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class ProductDetailsPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private CatalogService $catalogService,
        private FormFactoryInterface $formFactory,
        private UrlGeneratorInterface $urlGenerator,
        private FlashBagInterface $flashBag,
        private Environment $twig
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        if(!isset($options['productId']) || empty($options['productId'])) {
            $this->flashBag->add(
                Toast::ERROR,
                "Não foi possível localizar o produto desejado!"
            );
            return new RedirectResponse(
                $this->urlGenerator->generate("app_panel.product_catalog")
            );
        }

        $productId = $options['productId'];

        $product = $this->catalogService->getProduct($productId);
        if($product == null){
            $this->flashBag->add(
                Toast::ERROR,
                "Não foi possível localizar o produto desejado!"
            );

            return new RedirectResponse(
                $this->urlGenerator->generate("app_panel.product_catalog")
            );
        }

        return new Response($this->twig->render('@AppPanel/product_catalog/product_details.html.twig', [
            "product" => $product
        ]));
    }

}
