<?php

namespace App\Http\ArgumentResolver;

use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Exception\CommercialAccountUnavailableException;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use App\Exception\ResolverParamException;
use App\Service\SmartSlugGenerator;
use App\Support\Router\RouteConfigTrait;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class CommercialAccountClientValueResolver implements ValueResolverInterface
{
    use RouteConfigTrait;
    private const PARAM_KEY = 'commercial_handle';

    public function __construct(
        private readonly CommercialAccountRepository $commercialAccountRepository,
        private readonly CommercialAccountValueResolverGuard $guard,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @return iterable<CommercialAccount>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // Apenas verifique o typehint
        if ($argument->getType() !== CommercialAccount::class) {
            return [];
        }

        // Pegamos o handle da rota (classe ainda espera que o route param seja 'commercial_handle')
        $handle = $request->attributes->get(self::PARAM_KEY);

        $failConfig = $this->getFailConfig($request, self::PARAM_KEY);
        // Aplica regras de acesso
        $context = $request->attributes->get('context');
        if (!$context || !in_array($context, [BusinessContext::MANAGER, BusinessContext::CLIENT], true)) {
            $this->logger->error('Contexto de acesso inválido ou ausente na rota.', [
                'context' => $context,
                'route' => $request->attributes->get('_route'),
                'controller' => $request->attributes->get('_controller'),
                'handle' => $handle
            ]);
            throw new ResolverParamException(
                self::PARAM_KEY,
                'Não conseguimos identificar o contexto de acesso para esta conta. Por favor, tente novamente ou entre em contato com o suporte.',
                $failConfig['fail_route'] ?? null,
                $failConfig['fail_params'] ?? [],
                false,
                Response::HTTP_BAD_REQUEST
            );
        }

        // validar context para o resolver
        if ($context === BusinessContext::MANAGER) {
            return [];
        }

        if (!$handle || !SmartSlugGenerator::isValidHandleCommercial($handle)) {
            $this->logger->warning('Parâmetro de rota inválido ou ausente para CommercialAccountClientValueResolver.', [
                'param_key' => self::PARAM_KEY,
                'value' => $handle,
                'route' => $request->attributes->get('_route'),
                'controller' => $request->attributes->get('_controller')
            ]);
            throw new ResolverParamException(
                self::PARAM_KEY,
                'Parâmetro de rota inválido ou ausente.',
                $failConfig['fail_route'] ?? null,
                $failConfig['fail_params'] ?? []
            );
        }

        /** @var CommercialAccount|null $account */
        $account = $this->commercialAccountRepository->findOneBy(['handle' => $handle]);
       if (!$account) {
            $this->logger->warning('CommercialAccount não encontrada pelo CommercialAccountClientValueResolver.', [
                'route' => $request->attributes->get('_route'),
                'controller' => $request->attributes->get('_controller'),
                'handle' => $handle
            ]);
            throw new ResolverParamException(
                self::PARAM_KEY,
                sprintf('Conta comercial "%s" não encontrada.', $handle),
                $failConfig['fail_route'] ?? null,
                $failConfig['fail_params'] ?? [],
                false,
                Response::HTTP_NOT_FOUND
            );
        }

        // Verificação de status da conta.
        // Obter configuraçoes do perfil.
        $settings = $account->getSettings();
        if ($settings) {
            if(!$settings->getIsActive()){
                $message = $settings->getAbsenceMessage() ?? 'Esta conta comercial está desativada.';
                throw new CommercialAccountUnavailableException($account, $message);
            }
        }else{
            // Se nao houver configuraçoes, considere a conta inativa por segurança.
            throw new CommercialAccountUnavailableException($account, 'Esta conta comercial está desativada.');
        }

        $this->guard->assertAccessible(
            $account, 
            $context, 
            $failConfig['fail_route'] ?? null, 
            $failConfig['fail_params'] ?? []
        );

        yield $account;
    }
}
