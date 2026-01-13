<?php

namespace App\Bundles\PaymentBundle\Contract;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;

interface ConnectedAccountInterface
{
    public function getId(): ?int;

    public function getProfile(): WorkspaceProfile;
    public function setProfile(WorkspaceProfile $profile): self;

    /**
     * Retorna o ID da conta no gateway (ex: acct_123 para Stripe, user_id do MP).
     */
    public function getAccountId(): string;
    public function setAccountId(string $accountId): self;

    /**
     * Retorna o e-mail associado à conta.
     */
    public function getEmail(): string;
    public function setEmail(string $email): self;

    /**
     * Verifica se a conta está pronta para processar pagamentos.
     */
    public function isFullyEnabled(): bool;

    // diz se e o gateway padrao
    public function isDefault(): bool;

    /**
     * Preferências de métodos de pagamento
     */
    public function isAllowPix(): bool;
    public function setAllowPix(bool $allowPix): self;

    public function isAllowCreditCard(): bool;
    public function setAllowCreditCard(bool $allowCreditCard): self;

    public function isAllowTicket(): bool;
    public function setAllowTicket(bool $allowTicket): self;
}
