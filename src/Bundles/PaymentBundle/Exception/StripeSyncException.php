<?php

namespace App\Bundles\PaymentBundle\Exception;

/**
 * Exceção genérica para erros de sincronização entre
 * entidades locais e o Stripe.
 *
 * Usada por serviços de sincronização (ex: StripeEntitySyncService)
 * e seus manipuladores específicos (ProductSyncService, PriceSyncService, etc.)
 */
class StripeSyncException extends \RuntimeException
{
    private ?string $entityClass = null;
    private ?string $entityId = null;
    private ?string $stripeId = null;

    /**
     * @param string $message Mensagem de erro descritiva
     * @param string|null $entityClass Classe da entidade afetada
     * @param string|null $entityId ID local (ex: UUID, int)
     * @param string|null $stripeId ID do objeto no Stripe
     * @param \Throwable|null $previous Exceção anterior (encadeada)
     */
    public function __construct(
        string $message,
        ?string $entityClass = null,
        ?string $entityId = null,
        ?string $stripeId = null,
        ?\Throwable $previous = null
    ) {
        $this->entityClass = $entityClass;
        $this->entityId = $entityId;
        $this->stripeId = $stripeId;

        parent::__construct($this->buildMessage($message), 0, $previous);
    }

    private function buildMessage(string $message): string
    {
        $parts = [$message];

        if ($this->entityClass) {
            $parts[] = sprintf('[Entity: %s]', $this->entityClass);
        }

        if ($this->entityId) {
            $parts[] = sprintf('[ID: %s]', $this->entityId);
        }

        if ($this->stripeId) {
            $parts[] = sprintf('[StripeID: %s]', $this->stripeId);
        }

        return implode(' ', $parts);
    }

    public function getEntityClass(): ?string
    {
        return $this->entityClass;
    }

    public function getEntityId(): ?string
    {
        return $this->entityId;
    }

    public function getStripeId(): ?string
    {
        return $this->stripeId;
    }
}
