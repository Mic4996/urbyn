<?php

namespace App\Repository;

use App\Entity\Product;
use App\Entity\ProductFeature;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProductFeature>
 */
class ProductFeatureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductFeature::class);
    }

    /**
     * Verifica de forma eficiente se um produto possui uma feature específica.
     *
     * @param Product $product O produto a ser verificado.
     * @param string $featureLookupKey A chave da feature
     * @return bool
     */
    public function productHasFeature(Product $product, string $featureLookupKey): bool
    {
        $count = $this->createQueryBuilder('pf')
            ->select('COUNT(pf.id)')
            ->innerJoin('pf.feature', 'f') // 'feature' é a relação com a entidade que guarda a chave
            ->where('pf.product = :product')
            ->andWhere('f.lookupKey = :featureLookupKey')
            ->setParameter('product', $product)
            ->setParameter('featureLookupKey', $featureLookupKey)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

}