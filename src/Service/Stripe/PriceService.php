<?php

namespace App\Service\Stripe;

use App\Entity\Embedded\RecurringOptions;
use App\Entity\Price;
use App\Entity\Product;
use App\Repository\PriceRepository;
use App\Service\DateTimeHelper;
use Doctrine\ORM\EntityManagerInterface;

class PriceService
{
    public function __construct(
        private readonly PriceRepository $priceRepository,
        private readonly DateTimeHelper $dateTimeHelper,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Obtém um preço pelo ID do Stripe no banco de dados.
     *
     * @param \Stripe\Price|string $price
     * @return Price|null
     */
    public function getPrice(\Stripe\Price|string $price): ?Price
    {
        $priceId = is_string($price) ? $price : $price->id;

        return $this->priceRepository->findOneBy(['priceId' => $priceId]);
    }

    /**
     * Deleta um preço do banco de dados.
     *
     * @param \Stripe\Price $stripePrice
     * @return void
     *
     * @throws \Exception Se o preço não for encontrado ou erro na operação.
     */
    public function deletePrice(\Stripe\Price $stripePrice): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($stripePrice) {
            $price = $this->getPrice($stripePrice);
            if ($price === null) {
                throw new \Exception('Preço não encontrado para exclusão!');
            }

            $em->remove($price);
        });
    }

    /**
     * Atualiza um preço no banco de dados.
     *
     * @param \Stripe\Price $stripePrice
     * @return Price
     *
     * @throws \Exception Se o preço não for encontrado ou erro na operação.
     */
    public function updatePrice(\Stripe\Price $stripePrice): Price
    {
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($stripePrice) {

            $price = $this->getPrice($stripePrice);
            if ($price === null) {
                throw new \Exception('Preço não encontrado para atualização!');
            }

            $created = isset($stripePrice->created) ? $this->dateTimeHelper->fromTimestamp($stripePrice->created) : new \DateTime();
            $updated = isset($stripePrice->updated) ? $this->dateTimeHelper->fromTimestamp($stripePrice->updated) : new \DateTime();

            $recurringOptions = (new RecurringOptions())
                ->setIntervalType($stripePrice->recurring->interval)
                ->setIntervalCount($stripePrice->recurring->interval_count)
                ->setTrialPeriodDays($stripePrice->recurring->trial_period_days)
                ->setUsageType($stripePrice->recurring->usage_type);

            $price
                ->setCurrency($stripePrice->currency)
                ->setActive($stripePrice->active ?? true)
                ->setRecurring($recurringOptions)
                ->setTaxBehavior($stripePrice->tax_behavior)
                ->setUnitAmount($stripePrice->unit_amount)
                ->setMetadata($stripePrice->metadata->toArray() ?? [])
                ->setCreated($created)
                ->setUpdated($updated);

            $em->persist($price);

            return $price;
        });
    }

    /**
     * Cria um preço no banco de dados.
     *
     * @param \Stripe\Price $stripePrice
     * @return Price
     *
     * @throws \Exception Se o produto não for encontrado ou erro na operação.
     */
    public function createPrice(\Stripe\Price $stripePrice): Price
    {
        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($stripePrice) {

            $productId = is_string($stripePrice->product) ? $stripePrice->product : $stripePrice->product->id;

            /** @var Product|null $product */
            $product = $em->getRepository(Product::class)->findOneBy(['productId' => $productId]);

            $created = isset($stripePrice->created) ? $this->dateTimeHelper->fromTimestamp($stripePrice->created) : new \DateTime();
            $updated = isset($stripePrice->updated) ? $this->dateTimeHelper->fromTimestamp($stripePrice->updated) : new \DateTime();

            $recurringOptions = (new RecurringOptions())
                ->setIntervalType($stripePrice->recurring->interval)
                ->setIntervalCount($stripePrice->recurring->interval_count)
                ->setTrialPeriodDays($stripePrice->recurring->trial_period_days)
                ->setUsageType($stripePrice->recurring->usage_type);

            $price = (new Price())
                ->setPriceId($stripePrice->id)
                ->setCurrency($stripePrice->currency)
                ->setActive($stripePrice->active ?? true)
                ->setRecurring($recurringOptions)
                ->setTaxBehavior($stripePrice->tax_behavior)
                ->setUnitAmount($stripePrice->unit_amount)
                ->setMetadata($stripePrice->metadata->toArray() ?? [])
                ->setProduct($product) // Ou null na atualização do produto o preço e associado.
                ->setCreated($created)
                ->setUpdated($updated);

            $em->persist($price);

            return $price;
        });
    }
}
