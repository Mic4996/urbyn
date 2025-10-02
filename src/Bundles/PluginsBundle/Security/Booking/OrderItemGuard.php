<?php

namespace App\Bundles\PluginsBundle\Security\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\OrderItem;
use App\Bundles\PluginsBundle\Enum\Booking\BookingOrderStatus;
use App\Exception\AccessDeniedException;
use App\Support\Router\RedirectableExceptionTrait;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Serviço responsável por verificar se um OrderItem é acessível no contexto do Frontend.
 * * A validação crucial aqui é garantir que o item pertence a um Order em rascunho (DRAFT)
 * e que essa Order pertence à sessão/usuário autenticado.
 */
class OrderItemGuard
{
    use RedirectableExceptionTrait;

    public function __construct(
        private readonly Security $security // Assumindo injeção do Security para checagem de usuário
    ) {}

    /**
     * Confirma se o OrderItem é acessível e manipulável pelo usuário atual.
     * * @param string $context O contexto de acesso ('frontend', 'backend', etc.).
     */
    public function assertAccessible(
        OrderItem $item, 
        string $context, 
        ?string $failRoute = null, 
        array $failParams = []
    ): void {
        
        // Exemplo de verificação de segurança. Você precisará adaptar à sua lógica de Order
        $order = $item->getOrder();

        // O item deve estar associado a um pedido
        if ($order === null) {
            throw $this->createAccessDeniedException(
                'Item de pedido órfão.', 
                $failRoute, 
                $failParams
            );
        }

        // O pedido deve estar no status de RASCUNHO (DRAFT) para ser editável
        if ($order->getStatus() !== BookingOrderStatus::DRAFT) {
             throw $this->createAccessDeniedException(
                 'Pedido não está em rascunho e não pode ser editado.',
                 $failRoute, 
                 $failParams
             );
         }
        
        // (VERIFICAÇÃO CRUCIAL) O pedido deve pertencer ao usuário/sessão atual
        if ($order->getUser()->getId() !== $this->security->getUser()?->getId()) {
             throw $this->createAccessDeniedException(
                 'O pedido não pertence a você.',
                 $failRoute, 
                 $failParams
             );
         }
    }

    /**
     * Helper para lançar a exceção de negação de acesso com redirecionamento opcional.
     */
    private function createAccessDeniedException(string $message, ?string $failRoute, array $failParams): AccessDeniedException
    {
        return new AccessDeniedException(
            $message,
            $failRoute,
            $failParams
        );
    }
}
