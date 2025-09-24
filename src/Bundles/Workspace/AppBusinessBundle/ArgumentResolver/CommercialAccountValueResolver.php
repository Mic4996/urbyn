<?php
namespace App\Bundles\Workspace\AppBusinessBundle\ArgumentResolver;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Exception\CommercialAccountUnavailableException;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CommercialAccountValueResolver implements ValueResolverInterface
{
    public function __construct(
        private readonly CommercialAccountRepository $commercialAccountRepository
    ) {}

    /**
     * @return iterable<CommercialAccount>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        
        // Apenas verifique o typehint do argumento — não o nome.
        if ($argument->getType() !== CommercialAccount::class) {
            return [];
        }

        // Pegamos o handle da rota (classe ainda espera que o route param seja 'commercial_handle')
        $handle = $request->attributes->get('commercial_handle');

        if (!$handle) {
            // Retornar [] permitiria continuar a cadeia de resolvers; aqui opcionalmente podemos lançar.
            throw new NotFoundHttpException('O handle da conta comercial não foi encontrado na rota.');
        }

        /** @var CommercialAccount|null $account */
        $account = $this->commercialAccountRepository->findOneBy(['handle' => $handle]);

        if (!$account) {
            throw new NotFoundHttpException(sprintf('Conta comercial com o handle "%s" não encontradxa.', $handle));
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

        yield $account;
    }
}
