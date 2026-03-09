<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\PaymentBundle\Builder\PaymentMethodSettingsBuilder;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Form\Workspace\WorkspaceProfileSettingsFormType;
use App\Bundles\Core\Service\Workspace\WorkspaceStateManager;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\Core\Validator\Workspace\Guard\WorkspaceStateGuard;
use App\Bundles\Workspace\Commercial\Form\DeleteProfileType;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/settings', name: 'settings.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class SettingsController extends AbstractController
{
    use WorkspaceGuards;
    use HttpResponderTrait;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly PaymentMethodSettingsBuilder $paymentMethodSettingsBuilder,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger
    ) {}

    #[Route(name: "index", methods: ["GET"])]
    public function index(): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        
        $form = $this->createForm(WorkspaceProfileSettingsFormType::class, $profile);
        $formPaymentMethods = $this->createFormPaymentMethods($profile);

        $formDelete = $this->createForm(DeleteProfileType::class, null, [
            'action' => $this->generateUrl('wpc.delete'),
        ]);

        return $this->render('@wpc/settings.html.twig', [
            'formSettings' => $form->createView(),
            'formPaymentMethods' => $formPaymentMethods->createView(),
            'formDelete' => $formDelete->createView(),
        ]);
    }

    #[Route('/update', name: "update", methods: ["POST"])]
    public function update(Request $request, EntityManagerInterface $em, WorkspaceStateGuard $guard): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $oldState = $profile->isActive();

        $form = $this->createForm(WorkspaceProfileSettingsFormType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    // Se o gestor tentou mudar o isActive
                    if ($profile->isActive() !== $oldState) {
                        $guard->toggleState($profile, $profile->isActive());
                    }
                    if ($profile->getOnboardingStatus() === 'pending') {
                        $profile->setOnboardingStatus('completed');
                    }
                    $em->flush();
                    $this->addFlash(Toast::SUCCESS, 'Configurações salvas com sucesso.');
                    return $this->redirectToRoute('wpc.settings.index');
                } catch (\DomainException $e) {
                    // Captura as mensagens dos validadores
                    $this->addFlash(Toast::WARNING, $e->getMessage());
                    // Fazemos o detach para não salvar a alteração no flush se houver erro
                    $em->refresh($profile); 
                } catch (\Exception $e) {
                    $this->addFlash(Toast::ERROR, 'Algo deu errado, não foi possível atualizar as configurações do perfil.');
                    $this->logger->error('Não foi possivel atualizar as configurações de um perfil.',[
                        'exception' => $e->getMessage()
                    ]);
                }
            }else{
                $errorMessage = $this->getFirstFormError($form);
                $this->addFlash(Toast::ERROR, $errorMessage ?? "Erro ao atualizar as configurações.");
            }
        }

        return $this->redirectToRoute('wpc.settings.index');
    }

    private function createFormPaymentMethods(WorkspaceProfile $profile): FormInterface
    {
        // Criação do formulário
        $urlConfigureGateway = $this->urlGenerator->generate(
            'wpc.gateway.index'
        );
        
        $formOptions = $this->paymentMethodSettingsBuilder->buildOptions(
            !$this->subProvider->getDto()->isValid(),
            $urlConfigureGateway
        );
        $form = $this->paymentMethodSettingsBuilder->buildForm($profile, $formOptions);
        return $form;
    }

}
