<?php

namespace App\Service\Stripe;

use App\Entity\Price;
use App\Entity\Product;
use App\Enum\ProductProfileType;
use App\Factory\StripeClientFactory;
use App\Repository\ProductRepository;
use App\Service\DateTimeHelper;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\StripeClient;

class ProductService
{

    private StripeClient $stripeClient;

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly DateTimeHelper $dateTimeHelper,
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly EntityManagerInterface $em
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }



    /**
     * Obtém um produto pelo ID do Stripe.
     *
     * @param \Stripe\Product|string $product
     * @return Product|null
     */
    public function getProduct(\Stripe\Product|string $product): ?Product
    {
        $productId = is_string($product) ? $product : $product->id;

        return $this->productRepository->findOneBy(['productId' => $productId]);
    }

    /**
     * Deleta um produto do banco de dados.
     * 
     * @param \Stripe\Product $stripeProduct
     * @return void
     * 
     * @throws \RuntimeException Se o produto não for encontrado.
     * @throws \Throwable Em caso de erro no banco.
     */
    public function deleteProduct(\Stripe\Product $stripeProduct): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($stripeProduct) {
            $product = $this->getProduct($stripeProduct->id);

            if ($product === null) {
                throw new \RuntimeException("Produto não encontrado para deleção: {$stripeProduct->id}");
            }

            $em->remove($product);
        });
    }

    /**
     * Atualiza um produto no banco de dados.
     * 
     * @param \Stripe\Product $stripeProduct
     * @return Product
     * 
     * @throws \RuntimeException Se o produto não for encontrado.
     * @throws \Throwable Em caso de erro no banco.
     */
    public function updateProduct(\Stripe\Product $stripeProduct): Product
    {
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($stripeProduct) {

            $product = $this->getProduct($stripeProduct->id);
            if ($product === null) {
                throw new \RuntimeException("Produto não encontrado para atualização: {$stripeProduct->id}");
            }

            $created = $this->dateTimeHelper->fromTimestamp($stripeProduct->created);
            $updated = $this->dateTimeHelper->fromTimestamp($stripeProduct->updated);

            $product
                ->setName($stripeProduct->name)
                ->setDescription($stripeProduct->description ?? null)
                ->setActive($stripeProduct->active ?? true)
                ->setMetadata($stripeProduct->metadata->toArray() ?? [])
                ->setTaxCode($stripeProduct->tax_code ?? null)
                ->setCreated($created)
                ->setUpdated($updated);

            $em->persist($product);

            // Verificar se tem um preço associado em default_price
            $defaultPrice = $stripeProduct->default_price;
            if($defaultPrice !== null && $product->getPrice() === null) {
                $priceId = is_string($defaultPrice) ? $defaultPrice : $defaultPrice->id;
                /** @var Price|null $price */
                $price = $em->getRepository(Price::class)->findOneBy(['priceId' => $priceId]);
                if($price){
                    $price->setProduct($product);
                    $em->persist($price);
                } 
            }

            return $product;
        });
    }

    /**
     * Cria um produto no banco de dados.
     * 
     * @param \Stripe\Product $stripeProduct
     * @return Product
     * 
     * @throws \RuntimeException Se metadata inválida.
     * @throws \InvalidArgumentException Se tipo de perfil inválido.
     * @throws \Throwable Em caso de erro no banco.
     */
    public function createProduct(\Stripe\Product $stripeProduct): Product
    {
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($stripeProduct) {

            $created = $this->dateTimeHelper->fromTimestamp($stripeProduct->created);
            $updated = $this->dateTimeHelper->fromTimestamp($stripeProduct->updated);

            $metadata = $stripeProduct->metadata;
            $profileTypeValue = $metadata['profile_type'] ?? null;

            if ($profileTypeValue === null) {
                throw new \RuntimeException("Metadata do produto não contém a chave 'profile_type'.");
            }

            $productProfileType = ProductProfileType::tryFrom($profileTypeValue);
            if ($productProfileType === null) {
                throw new \InvalidArgumentException("Tipo de perfil inválido: '{$profileTypeValue}'.");
            }

            $product = (new Product())
                ->setProductId($stripeProduct->id)
                ->setName($stripeProduct->name)
                ->setDescription($stripeProduct->description ?? null)
                ->setActive($stripeProduct->active ?? true)
                ->setMetadata($metadata->toArray())
                ->setTaxCode($stripeProduct->tax_code ?? null)
                ->setCreated($created)
                ->setUpdated($updated)
                ->setProductProfileType($productProfileType);

            $em->persist($product);

            return $product;
        });
    }
}
