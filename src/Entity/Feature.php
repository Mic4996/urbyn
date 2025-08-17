<?php

namespace App\Entity;

use App\Repository\FeatureRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FeatureRepository::class)]
#[ORM\Table(name: 'features')]
class Feature
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    /**
     * Identificador único da funcionalidade na Stripe (ex: "feature_1234").
     * Usado para integração e sincronização com o Stripe.
     */
    #[ORM\Column(type: 'string', name: 'featureId', length: 255)]
    private string $featureId;

    /**
     * Código da funcionalidade (ex: "feature_1").
     * Usado para exibição e identificação da funcionalidade.
     */
    #[ORM\Column(type: 'string', name: 'lookupKey', length: 80)]
    private string $lookupKey;

    /**
     * Indica se a funcionalidade está ativa ou não.
     * - true: Funcionalidade ativa
     * - false: Funcionalidade esta arquivada
     */
    #[ORM\Column(type: 'boolean', name: 'active', options: ['default' => true])]
    private bool $active = true;

    /**
     * Nome da funcionalidade.
     */
    #[ORM\Column(type: 'string', name: 'name', length: 255)]
    private string $name;

    /**
     * Meta dados da funcionalidade.
     * - Esse campo é utilizado para armazenar informações adicionais sobre a funcionalidade, como tags, categorias, etc.
     * 
     * @var array|null
     */
    #[ORM\Column(type: 'json', name: 'metadata', nullable: true)]
    private ?array $metadata = null;

    #[ORM\OneToMany(
        mappedBy: 'feature',
        targetEntity: ProductFeature::class,
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    private Collection $productFeatures;

    public function __construct()
    {
        $this->productFeatures = new ArrayCollection();
    }

    public function getProductFeatures(): Collection
    {
        return $this->productFeatures;
    }

    public function addProductFeature(ProductFeature $productFeature): self
    {
        if (!$this->productFeatures->contains($productFeature)) {
            $this->productFeatures[] = $productFeature;
            $productFeature->setFeature($this);
        }

        return $this;
    }

    public function removeProductFeature(ProductFeature $productFeature): self
    {
        if ($this->productFeatures->removeElement($productFeature)) {
            if ($productFeature->getFeature() === $this) {
                $productFeature->setFeature(null);
            }
        }

        return $this;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function getFeatureId(): string
    {
        return $this->featureId;
    }

    /**
     * @param string $featureId
     * @return self
     */
    public function setFeatureId(string $featureId): self
    {
        $this->featureId = $featureId;
        return $this;
    }

    /**
     * @return string
     */
    public function getLookupKey(): string
    {
        return $this->lookupKey;
    }

/*     public function getManagementRoute(): ?string 
    {
        return FeatureLookupKey::tryFrom($this->lookupKey)?->getManagementRoute();
    } */

    /**
     * Retorna a label (rótulo) legível da funcionalidade.
     * Assume que a label está no campo 'name' da entidade,
     * que pode ser preenchido via Stripe ou por um painel de administração.
     */
    public function getLabel(): string
    {
        // Se houver uma label formatada em metadados, use-a.
        // Caso contrário, use o 'name' padrão.
        return $this->metadata['label'] ?? $this->name;
    }
    
    /**
     * Retorna a rota de gerenciamento da funcionalidade.
     * A rota pode ser armazenada nos metadados ou em outro campo da entidade.
     */
    public function getManagementRoute(): ?string
    {
        // Pega a rota dos metadados ou retorna null
        return $this->metadata['management_route'] ?? null;
    }

    /**
     * Retorna o valor de uma propriedade do recurso (ex: limite de endereços).
     * O valor é extraído dos metadados.
     */
    public function getAttribute(string $key): mixed
    {
        return $this->metadata[$key] ?? null;
    }

    /**
     * @param string $lookupKey
     * @return self
     */
    public function setLookupKey(string $lookupKey): self
    {
        $this->lookupKey = $lookupKey;
        return $this;
    }

    /**
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @param bool $active
     * @return self
     */
    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param string $name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    /**
     * @return array|null
     */
    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    /**
     * @param array|null $metadata
     * @return self
     */
    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }
}