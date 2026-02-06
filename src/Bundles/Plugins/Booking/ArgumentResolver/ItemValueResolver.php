<?php

namespace App\Bundles\Plugins\Booking\ArgumentResolver;

use App\Bundles\Core\Http\Resolver\AbstractHttpArgumentResolver;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Repository\ItemRepository;
use App\Bundles\Plugins\Booking\Security\ItemGuard;
use App\Support\Router\RouteConfigTrait;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class ItemValueResolver extends AbstractHttpArgumentResolver implements ValueResolverInterface
{ 
    use RouteConfigTrait;

    public function __construct(
        private readonly ItemRepository $itemRepository,
        private readonly ItemGuard $guard,
        LoggerInterface $logger
    ) {
        parent::__construct($logger);
    }

    public function supports(ArgumentMetadata $argument): bool
    {
        return $argument->getType() === Item::class;
    }

    /**
     * @return iterable<Item>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // Verifica o typehint
        if (!$this->supports($argument)) {
            return [];
        }

        $identifier = $this->createIdentifier($request, ['item']);
        if ($identifier->isEmpty()) {
            return [];
        }

        if (!$identifier->isNumericId()) {
            $this->fail(
                "O identificador do item reservável deve ser um ID numérico.",
                $identifier,
                $request,
                $this->getFailConfig($request, $identifier->getKey()),
                Response::HTTP_BAD_REQUEST
            );
        }

        $context = $request->attributes->get('context');
        if (!$this->isValidContext($context)) {
            $this->fail(
                'Contexto de acesso inválido ou ausente.',
                $identifier,
                $request,
                $this->getFailConfig($request, $identifier->getKey()),
                Response::HTTP_BAD_REQUEST
            );
        }

        // Busca o Item e lida com a falha
        $item = $this->itemRepository->find($identifier->getValue());
        if ($item === null) {
            $this->fail(
                'Item reservável não encontrado.',
                $identifier,
                $request,
                $this->getFailConfig($request, $identifier->getKey()),
                Response::HTTP_NOT_FOUND
            );
        }

        // Aplica regras de acesso
        $failConfig = $this->getFailConfig($request, $identifier->getKey());
        $this->guard->assertAccessible(
            $item,
            $context,
            $failConfig['fail_route'] ?? null,
            $failConfig['fail_params'] ?? []
        );

        yield $item;
    }
}
