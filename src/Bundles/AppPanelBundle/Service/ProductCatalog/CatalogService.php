<?php

namespace App\Bundles\AppPanelBundle\Service\ProductCatalog;

use App\Entity\Product;
use App\Repository\ProductRepository;

class CatalogService {

    public function __construct(private readonly ProductRepository $productRepository) {}

    public function getAllProducts(): array
    {
        return $this->productRepository->findAll();
    }

    public function getProduct(string $productId): ?Product
    {
        return $this->productRepository->findOneBy(['productId' => $productId]);
    }

}