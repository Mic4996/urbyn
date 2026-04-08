<?php

namespace App\Enum;

use App\Entity\Abstracts\AbstractOrder;

enum OrderStatus: string
{
    // Fluxo inicial do cliente
    case DRAFT = 'draft';                        // Pedido ainda sendo montado pelo cliente
    case AWAITING_CONFIRMATION = 'awaiting_confirmation'; // Aguardando aceitação do estabelecimento
    case CONFIRMED = 'confirmed'; // Pedido confirmado pelo estabelecimento
    
    // Pagamento
    case AWAITING_PAYMENT = 'awaiting_payment';  // Aguardando pagamento do cliente
    case PAID = 'paid';                          // Pedido pago pelo cliente

    // Execução do pedido
    case PROCESSING = 'processing';              // Pedido em preparo, produção ou envio
    case READY = 'ready';                        // Pedido pronto para retirada ou envio
    case DELIVERING = 'delivering';              // Em transporte / em rota
    case COMPLETED = 'completed';                // Concluído / entregue

    // Cancelamentos
    case REJECTED_NO_STOCK = 'rejected_no_stock'; // Recusado por falta de estoque
    case REJECTED_END_ESPEDIENT = 'rejected_end_espedient'; // Recusado por fim do expediente
    case CANCELED = 'canceled';                  // Cancelado após aceitação

    // Métodos auxiliares
    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Rascunho',
            self::AWAITING_CONFIRMATION => 'Aguardando confirmação',
            self::CONFIRMED => 'Pedido confirmado',
            self::AWAITING_PAYMENT => 'Aguardando pagamento',
            self::PAID => 'Pago',
            self::PROCESSING => 'Em preparo',
            self::READY => 'Pronto para retirada', 
            self::DELIVERING => 'Sendo entregue',
            self::COMPLETED => 'Concluído',
            self::CANCELED => 'Cancelado',
            self::REJECTED_NO_STOCK => 'Recusado (sem estoque)',
            self::REJECTED_END_ESPEDIENT => 'Recusado (fim do expediente)',
        };
    }

    /**
     * Retorna o ícone Lucide correspondente ao status
     */
    public function icon(): string
    {
        return match($this) {
            self::DRAFT => 'lucide:pencil-line',
            self::AWAITING_CONFIRMATION => 'lucide:clock-4',
            self::CONFIRMED => 'lucide:check-circle-2',
            self::AWAITING_PAYMENT => 'lucide:wallet',
            self::PAID => 'lucide:banknote',
            self::PROCESSING => 'lucide:timer',
            self::READY => 'lucide:package-check',
            self::DELIVERING => 'lucide:truck',
            self::COMPLETED => 'lucide:party-popper',
            self::REJECTED_NO_STOCK, self::REJECTED_END_ESPEDIENT, self::CANCELED => 'lucide:ban',
        };
    }

    /**
     * Retorna a cor Tailwind para badges ou círculos
     */
    public function color(): string
    {
        return match($this) {
            self::DRAFT => 'gray',
            self::AWAITING_CONFIRMATION => 'amber',
            self::CONFIRMED, self::PAID => 'emerald',
            self::AWAITING_PAYMENT => 'orange',
            self::PROCESSING => 'blue',
            self::READY => 'zinc',
            self::DELIVERING => 'purple',
            self::COMPLETED => 'green',
            self::REJECTED_NO_STOCK, self::REJECTED_END_ESPEDIENT, self::CANCELED => 'red',
        };
    }

    public function canBeCanceledBy(ActionSource $source): array
    {
        return match ($source) {
            ActionSource::SYSTEM   => [self::AWAITING_CONFIRMATION, self::AWAITING_PAYMENT],
            
            ActionSource::PAYMENT_GATEWAY => [self::AWAITING_PAYMENT, self::PAID],
            
            ActionSource::CUSTOMER => [
                self::AWAITING_CONFIRMATION, self::AWAITING_PAYMENT, 
                self::CONFIRMED, self::PAID
            ],
            
            ActionSource::SELLER => [
                self::DRAFT, self::AWAITING_CONFIRMATION, self::AWAITING_PAYMENT,
                self::CONFIRMED, self::PAID, self::PROCESSING
            ],
        };
    }

    /**
     * Label alternativo para visão do gestor (dashboard/admin).
     */
    public function managerLabel(): string
    {
        return match ($this) {
            self::DRAFT => 'Rascunho',
            self::AWAITING_CONFIRMATION => 'Confirmar pedido',
            self::CONFIRMED => 'Confirmar pedido',
            self::AWAITING_PAYMENT => 'Solicitar pagamento',
            self::PAID => 'Pago',
            self::PROCESSING => 'Iniciar processamento',
            self::READY => 'Marcar como pronto para retirada',
            self::DELIVERING => 'Em rota de entrega',
            self::COMPLETED => 'Concluir pedido',
            self::REJECTED_NO_STOCK => 'Recusar (sem estoque)',
            self::REJECTED_END_ESPEDIENT => 'Recusar (fim do expediente)',
            self::CANCELED => 'Cancelar pedido',
        };
    }

    public function colorClass(): string
    {
        return match ($this) {
            self::DRAFT => 'text-gray-500',
            self::AWAITING_CONFIRMATION => 'text-yellow-500',
            self::CONFIRMED => 'text-green-500',
            self::AWAITING_PAYMENT => 'text-blue-500',
            self::PAID => 'text-green-500',
            self::PROCESSING, self::READY, self::DELIVERING => 'text-zinc-500',
            self::COMPLETED => 'text-green-600',
            self::REJECTED_NO_STOCK, self::REJECTED_END_ESPEDIENT, self::CANCELED => 'text-red-600',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-gray-100 text-gray-800',
            self::AWAITING_CONFIRMATION => 'bg-yellow-100 text-yellow-800',
            self::CONFIRMED => 'bg-green-100 text-green-800',
            self::AWAITING_PAYMENT => 'bg-blue-100 text-blue-800',
            self::PAID => 'bg-green-100 text-green-800',
            self::PROCESSING, self::READY, self::DELIVERING => 'bg-zinc-100 text-zinc-950',
            self::COMPLETED => 'bg-green-100 text-green-800',
            self::REJECTED_NO_STOCK, self::REJECTED_END_ESPEDIENT, self::CANCELED => 'bg-red-100 text-red-800',
        };
    }

    public function isDraft(): bool
    {
        return $this === self::DRAFT;
    }
    
    public function isFinalized(): bool
    {
        return match ($this) {
            self::COMPLETED,
            self::CANCELED,
            self::REJECTED_NO_STOCK,
            self::REJECTED_END_ESPEDIENT => true,
            default => false,
        };
    }

    public function isActive(): bool
    {
        return match ($this) {
            self::AWAITING_CONFIRMATION,
            self::AWAITING_PAYMENT,
            self::PAID,
            self::CONFIRMED,
            self::PROCESSING,
            self::READY,
            self::DELIVERING => true,
            default => false,
        };
    }

    public function isPaid(): bool
    {
        return $this === self::PAID;
    }

    public function isCanceled(): bool
    {
        return $this === self::CANCELED;
    }

    public function isRejected(): bool 
    {
        return $this === self::REJECTED_NO_STOCK || $this === self::REJECTED_END_ESPEDIENT;
    }

    public function isRejectedNoStock(): bool
    {
        return $this === self::REJECTED_NO_STOCK;
    }

    public function isRejectedEndEspedient(): bool
    {
        return $this === self::REJECTED_END_ESPEDIENT;
    }

    public function isAwaitingPayment(): bool
    {
        return $this === self::AWAITING_PAYMENT;
    }

    public function isAwaitingConfirmation(): bool
    {
        return $this === self::AWAITING_CONFIRMATION;
    }

    public function isSuccess(): bool
    {
        return $this === self::COMPLETED;
    }

    public static function forManager(): array
    {
        return [
            self::AWAITING_CONFIRMATION,
            self::CONFIRMED,
            self::AWAITING_PAYMENT,
            self::PAID,
            self::PROCESSING,
            self::READY,
            self::DELIVERING,
            self::COMPLETED,
            self::CANCELED,
            self::REJECTED_NO_STOCK,
            self::REJECTED_END_ESPEDIENT,
        ];
    }



    /**
     * Retorna opções formatadas para o FormType (label => value),
     * filtrando o status atual e garantindo uma ordem lógica.
     */
    public static function optionsForForm(?self $current = null, bool $forManager = false): array
    {
        $options = [];
        foreach (self::forManager() as $status) {
            if ($current && $current === $status) {
                continue;
            }

            $label = $forManager ? $status->managerLabel() : $status->label();
            $options[$label] = $status;
        }

        return $options;
    }

    public static function cancelableStatuses(ActionSource $source): array
    {
        return match ($source) {
            ActionSource::CUSTOMER => [
                self::AWAITING_CONFIRMATION,
                self::AWAITING_PAYMENT,
                self::CONFIRMED,
                self::PAID,
            ],
            ActionSource::SELLER => [
                self::DRAFT,
                self::AWAITING_CONFIRMATION,
                self::AWAITING_PAYMENT,
                self::CONFIRMED,
                self::PAID,
            ],
            ActionSource::PAYMENT_GATEWAY => [
                self::AWAITING_PAYMENT,
                self::PAID,
            ],
            default => [],
        };
    }

    public static function isCancelable(ActionSource $source, self $status): bool
    {
        return in_array($status, self::cancelableStatuses($source), true);
    }
    
    // Class utilizados para ações e transições de status, como rótulos de botões e ícones.
    public function getActionLabel(): string
    {
        return match($this) {
            self::AWAITING_CONFIRMATION => 'Enviar p/ Confirmação',
            self::CONFIRMED             => 'Confirmar Pedido',
            self::AWAITING_PAYMENT      => 'Liberar para Pagamento',
            self::PAID                  => 'Confirmar Recebimento',
            self::PROCESSING            => 'Iniciar Preparo',
            self::READY                 => 'Marcar como Pronto',
            self::DELIVERING            => 'Sair para Entrega',
            self::COMPLETED             => 'Finalizar Pedido',
            self::CANCELED              => 'Cancelar Pedido',
            default                     => 'Avançar Status',
        };
    }

    public function getActionIcon(): string
    {
        return match($this) {
            self::AWAITING_CONFIRMATION => 'lucide:send',
            self::CONFIRMED             => 'lucide:check-circle',
            self::AWAITING_PAYMENT      => 'lucide:dollar-sign',
            self::PAID                  => 'lucide:dollar-sign',
            self::PROCESSING            => 'lucide:utensils',
            self::READY                 => 'lucide:package-check',
            self::DELIVERING            => 'lucide:truck',
            self::COMPLETED             => 'lucide:flag',
            self::CANCELED              => 'lucide:x-circle',
            default                     => 'lucide:chevron-right',
        };
    }

    /**
     * Verifica se o status possui um aviso crítico ou informativo para o lojista.
     */
    public function hasWarning(AbstractOrder $order): bool
    {
        return $this->getWarning($order) !== null;
    }

    /**
     * Retorna o texto de aviso específico para cada transição, 
     * adaptando a mensagem ao tipo de pagamento do pedido.
     */
    public function getWarning(AbstractOrder $order): ?string
    {
        $isOnlinePayment = $order->getPaymentMethod()?->isOnline();

        return match($this) {
            self::CONFIRMED => $isOnlinePayment 
                ? 'Ao confirmar, o <b>link de pagamento será liberado instantaneamente</b> no WhatsApp e na conta do cliente. Ajustes financeiros e de logística serão bloqueados para evitar divergências no checkout.'
                : 'Ao confirmar, o pedido será aceito e o cliente notificado no site e WhatsApp. O preparo deverá ser iniciado imediatamente.',
            
            //self::AWAITING_PAYMENT => 'Uma cobrança ativa será enviada. Certifique-se de que todos os valores estão corretos: uma vez gerado o link, o financeiro do pedido não poderá mais ser editado.',

            //self::PAID => "Esta ação consultará o gateway em tempo real. O status só mudará se a transação estiver liquidada na instituição financeira.",
            
            //self::PROCESSING => 'O cliente será notificado que o preparo começou. A partir daqui, a logística (entrega/retirada) e o agendamento ficam bloqueados para edição.',
            
            self::READY => 'O cliente será avisado que o pedido está pronto. Se for retirada, ele receberá as instruções de local.',
            
            self::DELIVERING => 'O status mudará para "Sendo entregue". Certifique-se de que o entregador já conferiu todos os itens.',
            
            self::COMPLETED => 'Finaliza o ciclo do pedido. Certifique-se de que o produto foi entregue ou retirado com sucesso.',
            
            default => null,
        };
    }
/*     public function getWarning(): ?string
    {
        return match($this) {
            self::CONFIRMED => 'Ao confirmar, o cliente receberá uma notificação imediata. O pedido permanecerá editável para ajustes de valores e logística até que o pagamento seja iniciado ou o preparo comece.',
            self::AWAITING_PAYMENT => 'Não será possível alterar a logística ou realizar ajustes de valores após esta ação. O cliente receberá uma notificação imediata solicitando o pagamento.',
            self::PAID => "Para fluxos de pagamento online, esta ação consultará o gateway em tempo real. O status só será alterado para 'Pago' caso a transação seja confirmada pela instituição financeira.",
            self::PROCESSING => 'O cliente será notificado imediatamente que o pedido entrou em produção. A partir deste ponto, não será mais possível realizar algumas edições como na logística.',
            self::READY => 'Uma notificação será enviada ao cliente informando que o pedido já pode ser retirado.',
            self::DELIVERING => 'Certifique-se de que o entregador já está com os produtos.',
            self::COMPLETED => 'Certifique-se de que a logística foi concluída (pedido retirado ou entregue) antes de finalizar.',
            default => null,
        };
    } */
}
