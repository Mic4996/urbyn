<?php

namespace App\Bundles\AppPanelBundle\Service\ProductCatalog;

use App\Entity\Feature;
use App\Repository\FeatureRepository;
use App\Service\Stripe\FeatureManager;
use Doctrine\ORM\EntityManagerInterface;

class FeatureService {

    public function __construct(
        private readonly FeatureRepository $featureRepository,
        private readonly FeatureManager $featureManager,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Obtém todos os recursos disponíveis.
     * 
     * @return Feature[] Lista de recursos disponíveis.
     */
    public function getAllFeatures(): array {
        return $this->featureRepository->findBy([], ['active' => 'DESC']);
    }

    public function getFeatureById(string $id): ?Feature {
        return $this->featureRepository->find($id);
    }
}