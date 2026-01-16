<?php

namespace App\Entity;

use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderActionSource;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;
use App\Repository\OrderChangeLogRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderChangeLogRepository::class)]
#[ORM\Table(name: 'order_change_log')]
#[ORM\Index(name: 'idx_order_change_order', columns: ['order_id'])]
#[ORM\Index(name: 'idx_order_change_field', columns: ['field'])]
#[ORM\Index(name: 'idx_order_change_changed_at', columns: ['changed_at'])]
class OrderChangeLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private int $id;

    #[ORM\ManyToOne(targetEntity: AbstractOrder::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private AbstractOrder $order;

    #[ORM\Column(enumType: OrderChangeField::class)]
    private OrderChangeField $field;

    /** 
     * Use JSON para suportar qualquer estrutura/enum. 
     * Doctrine: "json" mapeia para JSON (MySQL ≥5.7/Postgres) ou TEXT com serialize.
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private mixed $oldValue = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private mixed $newValue = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $changedAt;

    #[ORM\Column(type: 'string', length: 50, enumType: OrderActionSource::class)]
    private OrderActionSource $source;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note = null;

    public function __construct(
        AbstractOrder $order,
        OrderChangeField $field,
        mixed $oldValue,
        mixed $newValue,
        OrderActionSource $source,
        ?string $note = null
    ) {
        $this->order = $order;
        $this->field = $field;
        $this->oldValue = self::normalize($oldValue);
        $this->newValue = self::normalize($newValue);
        $this->changedAt = new \DateTimeImmutable();
        $this->source = $source;
        $this->note = $note;
    }

    /** Converte enums/objetos simples para representações serializáveis. */
    private static function normalize(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return ['__enum' => $value::class, 'value' => $value->value, 'name' => $value->name];
        }
        if ($value instanceof \DateTimeInterface) {
            return ['__datetime' => $value->format(\DateTimeInterface::ATOM)];
        }
        // objetos com getId()
        if (is_object($value) && method_exists($value, 'getId')) {
            return ['__entity' => $value::class, 'id' => $value->getId()];
        }
        return $value;
    }

    /** Helpers para re-hidratar enums comuns quando necessário */
    public function getOldStatus(): ?OrderStatus
    {
        return $this->field === OrderChangeField::STATUS ? $this->denormalizeEnum($this->oldValue, OrderStatus::class) : null;
    }
    public function getNewStatus(): ?OrderStatus
    {
        return $this->field === OrderChangeField::STATUS ? $this->denormalizeEnum($this->newValue, OrderStatus::class) : null;
    }
    private function denormalizeEnum(mixed $payload, string $enumFqcn): ?\BackedEnum
    {
        if (is_array($payload) && ($payload['__enum'] ?? null) === $enumFqcn) {
            /** @var class-string<\BackedEnum> $enumFqcn */
            return $enumFqcn::from($payload['value']);
        }
        return null;
    }

    // Getters básicos
    public function getId(): int { return $this->id; }
    public function getOrder(): AbstractOrder { return $this->order; }
    public function setOrder(AbstractOrder $order): static
    {
        $this->order = $order;

        return $this;
    }
    
    public function getField(): OrderChangeField { return $this->field; }
    public function getOldValue(): mixed { return $this->oldValue; }
    public function getNewValue(): mixed { return $this->newValue; }
    public function getChangedAt(): \DateTimeImmutable { return $this->changedAt; }
    public function getSource(): OrderActionSource { return $this->source; }
    public function getSourceLabel(): string { 
        return $this->source->label($this->order); 
    }

    public function setSource(OrderActionSource $source): self { 
        $this->source = $source; 
        return $this; 
    }
    public function getNote(): ?string { return $this->note; }

    // Fábricas de conveniência
    public static function forStatus(AbstractOrder $order, OrderStatus $old, OrderStatus $new, OrderActionSource $source, ?string $note = null): self
    {
        return new self($order, OrderChangeField::STATUS, $old, $new, $source, $note);
    }

    public static function forPaymentMethod(AbstractOrder $order, string $old, string $new, OrderActionSource $source, ?string $note = null): self
    {
        return new self($order, OrderChangeField::PAYMENT_METHOD, $old, $new, $source, $note);
    }

    public static function forDeliveryType(AbstractOrder $order, string $old, string $new, OrderActionSource $source, ?string $note = null): self
    {
        return new self($order, OrderChangeField::DELIVERY_TYPE, $old, $new, $source, $note);
    }
}
