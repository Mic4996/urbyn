<?php

namespace App\Bundles\PaymentBundle\Controller\Manager;

use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\PaymentBundle\Builder\PaymentMethodSettingsBuilder;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Validator\Workspace\Guard\WorkspacePaymentGuard;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\GatewayAccessVoter;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/payment-methods', name: 'payment_methods.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class PaymentMethodsController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly PaymentMethodSettingsBuilder $paymentMethodSettingsBuilder,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly LoggerInterface $logger
    ) {
    }

    #[Route('/update', name: "update", methods: ["POST"])]
    #[IsGranted(GatewayAccessVoter::ACCESS)]
    public function update(Request $request, WorkspacePaymentGuard $guard): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        // Criação do formulário de configurações de pagamento
        $formPaymentMethods = $this->createFormPaymentMethods($profile);
        $formPaymentMethods->handleRequest($request);

        if ($formPaymentMethods->isSubmitted()) {
            try {
                $guard->checkTransition($profile, $formPaymentMethods->getData());
                if ($this->paymentMethodSettingsBuilder->handleFormSubmit($formPaymentMethods, $profile)) {
                    $this->addFlash(Toast::SUCCESS, 'Configurações de pagamento atualizadas com sucesso.');
                } else {
                    $this->addFlash(Toast::ERROR, 'Não foi possível atualizar as configurações de pagamento.');
                }
            } catch (\Exception $e) {
                $this->logger->error('Erro ao atualizar configurações de pagamento: ' . $e->getMessage(), [
                    'exception' => $e,
                    'profile_id' => $profile->getId()
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao atualizar as configurações de pagamento.');
            }
        }

        return $this->redirect($this->urlResolver->resolveRoute("settings.index") ?? $this->wsProvider->getUrl());
    }

    private function createFormPaymentMethods(WorkspaceProfileInterface $profile): FormInterface
    {
        // Criação do formulário
        $formOptions = $this->paymentMethodSettingsBuilder->buildOptions(
            !$this->subProvider->getDto()->isValid(),
        );
        $form = $this->paymentMethodSettingsBuilder->buildForm($profile, $formOptions);
        return $form;
    }

}