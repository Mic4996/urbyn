<?php

namespace App\Bundles\Core\Enum\Platform\Messaging;

enum WhatsAppStatus: string
{
    case PENDING = 'pending';       // Nunca iniciou a verificação [cite: 2025-08-17]
    case CODE_SENT = 'code_sent';   // Código enviado, aguardando digitação [cite: 2025-08-17]
    case VERIFIED = 'verified';     // Número validado com sucesso [cite: 2025-08-17]

    public function label(): string
    {
        return match($this) {
            self::PENDING => 'Pendente',
            self::CODE_SENT => 'Aguardando Código',
            self::VERIFIED => 'Verificado',
        };
    }

     public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public function isCodeSent(): bool
    {
        return $this === self::CODE_SENT;
    }

    public function isVerified(): bool
    {
        return $this === self::VERIFIED;
    }
}