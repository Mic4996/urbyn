<?php

namespace App\Entity;

use App\Repository\ProductFeatureRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductFeatureRepository::class)]
#[ORM\Table(name: 'product_features')]
class ProductFeature
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'productFeatures')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Product $product = null;

    #[ORM\ManyToOne(targetEntity: Feature::class, inversedBy: 'productFeatures')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Feature $feature = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $stripeProductFeatureId = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): self
    {
        $this->product = $product;
        return $this;
    }

    public function getFeature(): ?Feature
    {
        return $this->feature;
    }

    public function setFeature(?Feature $feature): self
    {
        $this->feature = $feature;
        return $this;
    }

    public function getStripeProductFeatureId(): ?string
    {
        return $this->stripeProductFeatureId;
    }

    public function setStripeProductFeatureId(?string $stripeProductFeatureId): self
    {
        $this->stripeProductFeatureId = $stripeProductFeatureId;
        return $this;
    }
}
