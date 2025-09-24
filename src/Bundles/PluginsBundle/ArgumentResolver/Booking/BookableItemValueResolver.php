<?php
namespace App\Bundles\PluginsBundle\ArgumentResolver\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Repository\Booking\BookableItemRepository;
use App\Bundles\PluginsBundle\Security\Booking\BookableItemGuard;
use App\Exception\ResolverParamNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BookableItemValueResolver implements ValueResolverInterface
{
    public function __construct(
        private readonly BookableItemRepository $bookableItemRepository,
        private readonly BookableItemGuard $guard
    ) {}

    /**
     * @return iterable<BookableItem>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // Apenas verifique o typehint do argumento — não o nome.
        if ($argument->getType() !== BookableItem::class) {
            return [];
        }

        $redirectRoute = $request->attributes->get('fail_route');
        $redirectParams = $request->attributes->get('fail_params', []);

        // Preenche parâmetros que vieram como `null` no defaults
        foreach ($redirectParams as $key => $value) {
            if ($value === null && $request->attributes->has($key)) {
                $redirectParams[$key] = $request->attributes->get($key);
            }
        }

        $bookableItemId = $request->attributes->get('item_id')
            ?? $request->attributes->get($argument->getName());

        if (!$bookableItemId || !is_numeric($bookableItemId)) {
            throw new NotFoundHttpException(sprintf(
                "Parâmetro de rota inválido ou ausente para '%s'.",
                $argument->getName()
            ));
        }

        $item = $this->bookableItemRepository->find($bookableItemId);
        if ($item === null) {

            if ($redirectRoute === null) {
                throw new NotFoundHttpException(
                    sprintf("O item reservável com id '%s' não encontrado.", $bookableItemId)
                );
            }

            throw new ResolverParamNotFoundException(
                $redirectRoute,
                $redirectParams,
                sprintf(
                    "O item reservável com id '%s' não encontrado.",
                    $bookableItemId
                )
            );
        }

        // Aplica regras de acesso
        $context = $request->attributes->get('context');
        if ($context === null) {
            // Lançar exessao generica
            throw new NotFoundHttpException(
                "Contexto de acesso não definido para verificação de permissão."
            );
        }

        $this->guard->assertAccessible($item, $context, $redirectRoute, $redirectParams);

        yield $item;
    }
}
