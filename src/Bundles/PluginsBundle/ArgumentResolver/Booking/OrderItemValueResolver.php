<?php

namespace App\Bundles\PluginsBundle\ArgumentResolver\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\OrderItem;
use App\Bundles\PluginsBundle\Repository\Booking\OrderItemRepository;
use App\Bundles\PluginsBundle\Security\Booking\OrderItemGuard;
use App\Support\Router\RouteConfigTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Resolve o parâmetro 'OrderItem' para o controlador, buscando-o pelo ID
 * e garantindo que seja acessível através do OrderItemGuard.
 */
class OrderItemValueResolver implements ValueResolverInterface
{
    use RouteConfigTrait;

    private const PARAM_KEY = 'order_item_id'; // O ID do OrderItem na rota é 'id'

    public function __construct(
        private readonly OrderItemRepository $orderItemRepository,
        private readonly OrderItemGuard $guard
    ) {}

    /**
     * @return iterable<OrderItem>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // Verifica o typehint
        if ($argument->getType() !== OrderItem::class) {
            return [];
        }

        // Tenta obter o ID (usando 'id' conforme definido na rota)
        $itemId = $request->attributes->get(self::PARAM_KEY);

        if (!$itemId || !is_numeric($itemId)) {
            // Se o ID não existir ou for inválido, lançamos NotFound
            throw new NotFoundHttpException('ID do OrderItem inválido ou ausente.');
        }

        // Busca o Item e lida com a falha
        // Assumindo que o OrderItemRepository tem um método find()
        /** @var OrderItem|null $item */
        $item = $this->orderItemRepository->find($itemId);
        if ($item === null) {
            throw new NotFoundHttpException(sprintf("OrderItem com id '%s' não encontrado.", $itemId));
        }

        // Aplica regras de acesso (Segurança)
        $context = $request->attributes->get('context', 'frontend'); // Define contexto padrão
        
        $failConfig = $this->getFailConfig($request, self::PARAM_KEY);
        
        $this->guard->assertAccessible(
            $item, 
            $context, 
            $failConfig['fail_route'] ?? null, 
            $failConfig['fail_params'] ?? []
        );

        yield $item;
    }
}
