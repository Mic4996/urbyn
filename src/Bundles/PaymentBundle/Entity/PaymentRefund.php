<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Enum\RefundStatus;
use App\Bundles\PaymentBundle\Repository\PaymentRefundRepository;
use App\Common\Traits\TimestampableTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaymentRefundRepository::class)]
#[ORM\Table(name: 'payment_bundle__refunds')]
#[ORM\HasLifecycleCallbacks]
class PaymentRefund
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Payment::class, inversedBy: 'refunds')]
    #[ORM\JoinColumn(name: 'payment_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Payment $payment;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $amount = 0;

    #[ORM\Column(enumType: RefundStatus::class)]
    private RefundStatus $status = RefundStatus::PENDING;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $gatewayRefundId = null;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $attempts = 0;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $nextAttemptAt = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $errorLogs = [];

    public function __construct(Payment $payment, int $amount)
    {
        $this->payment = $payment;
        $this->amount = $amount;
        $this->status = RefundStatus::PENDING;
        $this->attempts = 0;
        $this->errorLogs = [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPayment(): Payment
    {
        return $this->payment;
    }

    /**
     * @return int valor em centavos
     */
    public function getAmount(): int { return $this->amount; }

    /**
     * @param int $amount valor em centavos
     */
    public function setAmount(int $amount): self { $this->amount = $amount; return $this; }

    public function getStatus(): RefundStatus
    {
        return $this->status;
    }

    public function setStatus(RefundStatus $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getGatewayRefundId(): ?string
    {
        return $this->gatewayRefundId;
    }

    public function setGatewayRefundId(?string $gatewayRefundId): self
    {
        $this->gatewayRefundId = $gatewayRefundId;
        return $this;
    }

    public function getAttempts(): int
    {
        return $this->attempts;
    }

    public function incrementAttempts(): self
    {
        $this->attempts++;
        return $this;
    }

    public function getNextAttemptAt(): ?\DateTimeInterface
    {
        return $this->nextAttemptAt;
    }

    public function setNextAttemptAt(?\DateTimeInterface $nextAttemptAt): self
    {
        $this->nextAttemptAt = $nextAttemptAt;
        return $this;
    }

    public function getErrorLogs(): array
    {
        return $this->errorLogs ?? [];
    }

    /**
     * Adiciona uma entrada de erro com timestamp para facilitar o debug via SSH ou Painel.
     */
    public function addErrorLog(string $message): self
    {
        $this->errorLogs[] = [
            'date' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'message' => $message,
            'attempt' => $this->attempts
        ];

        return $this;
    }
}