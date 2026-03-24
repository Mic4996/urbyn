<?php

namespace App\Enum;

enum UserIdentificationStatus: string
{
    case PENDING = 'pending';   // Em análise pelo Admin
    case VERIFIED = 'verified'; // Aprovado e validado
    case REJECTED = 'rejected'; // Recusado (permite nova tentativa do usuário)

    public function getLabel(): string
    {
        return match($this) {
            self::PENDING => 'Pendente de Validação',
            self::VERIFIED => 'Documento Verificado',
            self::REJECTED => 'Dados Rejeitados'
        };
    }

    /**
     * Define se o usuário pode editar o formulário.
     * Editável apenas se for REJECTED ou se nunca preencheu (null no controller).
     */
    public function canEdit(): bool
    {
        return $this === self::REJECTED;
    }

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public function isVerified(): bool
    {
        return $this === self::VERIFIED;
    }

    public function isRejected(): bool
    {
        return $this === self::REJECTED;
    }
}