<?php

namespace App\Entity;

use App\Entity\Embedded\RecurringOptions;
use App\Enum\TaxBehavior;
use App\Repository\PriceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PriceRepository::class)]
#[ORM\Table(name: 'prices')]
class Price
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    /**
     * Identificador único do preço na Stripe (ex: "price_1234").
     * Usado para integração e sincronização com o Stripe.
     */
    #[ORM\Column(type: 'string', name: 'priceId', length: 255)]
    private string $priceId;

    /**
     * Código da moeda (ISO 4217), ex: BRL, USD, EUR.
     * Usado para exibição e cálculos de valores.
     */
    #[ORM\Column(type: 'string', name: 'currency', length: 3, options: ['default' => 'brl'])]
    private string $currency = 'BRL';

    /**
     * Status de ativação do preço.
     * Define se o preço está disponível para novos clientes.
     */
    #[ORM\Column(type: 'boolean', name: 'active', options: ['default' => true])]
    private bool $active = true;

    /**
     * Configurações de recorrência (mensal, anual, etc.).
     * Contém intervalo, contagem, período de teste e tipo de uso.
     */
    #[ORM\Embedded(class: RecurringOptions::class)]
    private RecurringOptions $recurring;

    /**
     * Comportamento fiscal (inclusive, exclusive, unspecified).
     * Determina como os impostos são aplicados sobre o valor.
     */
    #[ORM\Column(
        type: 'string',
        name: 'taxBehavior',
        length: 20,
        enumType: TaxBehavior::class,
        options: ['default' => TaxBehavior::UNSPECIFIED->value]
    )]
    private TaxBehavior $taxBehavior = TaxBehavior::UNSPECIFIED;

    /**
     * Valor unitário do preço em centavos (ex: R$ 10,00 = 1000).
     */
    #[ORM\Column(type: 'integer', name: 'unitAmount', options: ['default' => 0])]
    private int $unitAmount = 0;

    /**
     * Metadados adicionais (chave-valor) para uso interno.
     */
    #[ORM\Column(type: 'json', name: 'metadata', nullable: true)]
    private ?array $metadata = null;

    #[ORM\OneToOne(targetEntity: Product::class, inversedBy: 'price', cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Product $product = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'created')]
    private \DateTimeImmutable $created;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'updated')]
    private \DateTimeImmutable $updated;

    public function __construct() {
        $now = new \DateTimeImmutable();
        $this->created = $now;
        $this->updated = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function getPriceId(): string
    {
        return $this->priceId;
    }

    /**
     * @param string $priceId
     * @return self
     */
    public function setPriceId(string $priceId): self
    {
        $this->priceId = $priceId;
        return $this;
    }

    /**
     * @return string
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * @param string $currency
     * @return self
     */
    public function setCurrency(string $currency): self
    {
        $this->currency = $currency;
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
     * @return RecurringOptions
     */
    public function getRecurring(): RecurringOptions
    {
        return $this->recurring;
    }

    /**
     * @param RecurringOptions $recurring
     * @return self
     */
    public function setRecurring(RecurringOptions $recurring): self
    {
        $this->recurring = $recurring;
        return $this;
    }

    /**
     * @return TaxBehavior
     */
    public function getTaxBehavior(): TaxBehavior
    {
        return $this->taxBehavior;
    }

    /**
     * @param null|string|TaxBehavior $taxBehavior
     * @return self
     * 
     * @throws \InvalidArgumentException Se o valor não for válido.
     */
    public function setTaxBehavior(null|string|TaxBehavior $taxBehavior): self
    {
        if (is_string($taxBehavior)) {
            try {
                $taxBehavior = TaxBehavior::from($taxBehavior);
            } catch (\ValueError $e) {
                throw new \InvalidArgumentException('Invalid tax behavior value: ' . $e->getMessage(), 0, $e);
            }
        }

        $this->taxBehavior = $taxBehavior;
        return $this;
    }

    /**
     * @return int
     */
    public function getUnitAmount(): int
    {
        return $this->unitAmount;
    }

    /**
     * @param int $unitAmount
     * @return self
     */
    public function setUnitAmount(int $unitAmount): self
    {
        $this->unitAmount = $unitAmount;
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

    /**
     * @return Product
     */
    public function getProduct(): Product
    {
        return $this->product;
    }

    /**
     * @param Product|null $product
     * @return self
     */
    public function setProduct(?Product $product): self
    {
        $this->product = $product;
        return $this;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getCreated(): \DateTimeImmutable
    {
        return $this->created;
    }

    /**
     * @param \DateTimeImmutable $created
     * @return self
     */
    public function setCreated(\DateTimeImmutable $created): self
    {
        $this->created = $created;
        return $this;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getUpdated(): \DateTimeImmutable
    {
        return $this->updated;
    }

    /**
     * @param \DateTimeImmutable $updated
     * @return self
     */
    public function setUpdated(\DateTimeImmutable $updated): self
    {
        $this->updated = $updated;
        return $this;
    }

}
