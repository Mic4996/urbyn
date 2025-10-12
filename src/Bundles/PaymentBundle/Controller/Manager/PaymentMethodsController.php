<?php

namespace App\Bundles\PaymentBundle\Controller\Manager;

use App\Bundles\PaymentBundle\Builder\PaymentMethodSettingsBuilder;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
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
    private WorkspaceProfileInterface $workspaceProfile;

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly PaymentMethodSettingsBuilder $paymentMethodSettingsBuilder,
        private readonly LoggerInterface $logger
    ) {
        $this->workspaceProfile = $workspaceProfileProvider->getProfile();
    }

    #[Route('/update', name: "update", methods: ["POST"])]
    public function update(Request $request): Response
    {
        // URL para redirecionamento após a ação
        $afterActionUrl = $request->query->getString('after_action_url', $this->workspaceProfileProvider->getWorkspaceUrl());
        
        // Criação do formulário de configurações de pagamento
        $formPaymentMethods = $this->createFormPaymentMethods($this->workspaceProfile);
        $formPaymentMethods->handleRequest($request);

        if ($formPaymentMethods->isSubmitted()) {
            try {
                if ($this->paymentMethodSettingsBuilder->handleFormSubmit($formPaymentMethods, $this->workspaceProfile)) {
                    $this->addFlash(Toast::SUCCESS, 'Configurações de pagamento atualizadas com sucesso.');
                } else {
                    $this->addFlash(Toast::ERROR, 'Não foi possível atualizar as configurações de pagamento.');
                }
            } catch (\Exception $e) {
                $this->logger->error('Erro ao atualizar configurações de pagamento: ' . $e->getMessage(), [
                    'exception' => $e,
                    'profile_id' => $this->workspaceProfile->getId()
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao atualizar as configurações de pagamento.');
            }
        }

        return $this->redirect($afterActionUrl);
    }

    private function createFormPaymentMethods(WorkspaceProfileInterface $profile): FormInterface
    {
        // Criação do formulário
        $formOptions = $this->paymentMethodSettingsBuilder->buildOptions(
            $profile,
            $this->subscriptionProvider->isConfigurationBlocked()
        );
        $form = $this->paymentMethodSettingsBuilder->buildForm($profile, $formOptions);
        return $form;
    }

}