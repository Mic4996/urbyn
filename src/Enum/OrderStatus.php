<?php

namespace App\Enum;

enum OrderStatus: string
{
    // Quando o usuario esta montando o pedido.
    case DRAFT = 'draft';

    // Criado pelo cliente, aguardando o estabelecimento analisar.
    case AWAITING_CONFIRMATION = 'awaiting_confirmation';

    // Estabelecimento aceitou o pedido, aguardando pagamento (se aplicável).
    case AWAITING_PAYMENT = 'awaiting_payment';

    // Pagamento efetuado, aguardando execução (ex: preparo, envio, entrega).
    case PROCESSING = 'processing';

    // Pedido concluído com sucesso (entregue ou serviço realizado).
    case COMPLETED = 'completed';

    // Pedido rejeitado pelo estabelecimento antes da confirmação.
    case REJECTED = 'rejected';

    // Pedido cancelado (por cliente ou loja) após confirmação.
    case CANCELED = 'canceled';

    public function label(): string
    {
        return match($this) {
            self::DRAFT => 'Rascunho',
            self::AWAITING_CONFIRMATION => 'Aguardando confirmação do estabelecimento',
            self::AWAITING_PAYMENT => 'Aguardando pagamento',
            self::PROCESSING => 'Em processamento',
            self::COMPLETED => 'Concluído',
            self::REJECTED => 'Recusado pelo estabelecimento',
            self::CANCELED => 'Cancelado',
        };
    }

    public function colorClass(): string
    {
        return match($this) {
            self::DRAFT => 'text-gray-500',
            self::AWAITING_CONFIRMATION => 'text-yellow-500',
            self::AWAITING_PAYMENT => 'text-blue-500',
            self::PROCESSING => 'text-indigo-500',
            self::COMPLETED => 'text-green-600',
            self::REJECTED, self::CANCELED => 'text-red-600',
        };
    }

    public function isFinalized(): bool
    {
        return match($this) {
            self::COMPLETED,
            self::REJECTED,
            self::CANCELED => true,
            default => false,
        };
    }

    public function isActive(): bool
    {
        return match($this) {
            self::AWAITING_CONFIRMATION,
            self::AWAITING_PAYMENT,
            self::PROCESSING => true,
            default => false,
        };
    }

    public function isDraft(): bool
    {
        return $this === self::DRAFT;
    }

}
