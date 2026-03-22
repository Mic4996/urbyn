<?php

namespace App\Bundles\Core\Dto\Platform\Messaging;

use App\Bundles\Core\Enum\Platform\Messaging\WhatsAppStatus;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO para captura e validação inicial do WhatsApp
 */
class WhatsAppVerificationDto
{
    #[Assert\Expression(
        expression: "this.getStatus().isPending() ? value != null : true",
        message: "O número de WhatsApp é obrigatório.",
    )]
    #[Assert\Regex(
        pattern: "/^\d{11}$/",
        message: 'O número deve conter DDD e 9 dígitos.',
    )]
    private ?string $phone = null;

    #[Assert\Expression(
        expression: "this.getStatus().isCodeSent() ? value != null : true",
        message: "O código de verificação é obrigatório.",
    )]
    #[Assert\Regex(
        pattern: "/^\d{6}$/",
        message: 'O código de verificação deve conter 6 dígitos.'
    )]
    private ?string $verificationCode = null;

    // Inicialize com PENDING para evitar erros de tipagem na Expression
    private WhatsAppStatus $status = WhatsAppStatus::PENDING;

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): void
    {
        $this->phone = $phone;
    }

    public function getVerificationCode(): ?string
    {
        return $this->verificationCode;
    }

    public function setVerificationCode(?string $verificationCode): void
    {
        $this->verificationCode = $verificationCode;
    }

    public function getStatus(): WhatsAppStatus
    {
        return $this->status;
    }

    public function setStatus(WhatsAppStatus $status): void
    {
        $this->status = $status;
    }
}