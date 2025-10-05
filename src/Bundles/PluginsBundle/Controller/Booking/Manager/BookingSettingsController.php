<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Manager;

use App\Bundles\PluginsBundle\Form\Booking\BookingPluginSettingsFormType;
use App\Bundles\PluginsBundle\Service\Booking\CatalogService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use  App\Bundles\Workspace\Registry\WorkspaceProfileResolverRegistry;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
#[Route('/panel/plugins/booking/settings', name: 'booking_manager.settings.')]
#[IsGranted('ROLE_USER')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class BookingSettingsController extends AbstractController
{
    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly CatalogService $catalogService,
        private readonly LoggerInterface $logger
    ) {
        $this->workspaceProfile = $workspaceProfileResolverRegistry->resolveForCurrentUser();
    }

    #[Route(name: 'index', methods: ['GET'])]
    public function index(): Response
    {
       $catalog = $this->catalogService->getCatalog($this->workspaceProfile);
       $form = $this->createForm(BookingPluginSettingsFormType::class, $catalog->getSettings());
        return $this->render('@Plugin/booking/settings.html.twig',[
            'form' => $form->createView()
        ]);
    }

    #[Route('/update', name: 'update', methods: ['POST'])]
    public function updateSettings(Request $request): Response
    {
        $catalog = $this->catalogService->getCatalog($this->workspaceProfile);
        $form = $this->createForm(BookingPluginSettingsFormType::class, $catalog->getSettings());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->catalogService->saveSettings($form->getData(), $this->workspaceProfile);
                $this->addFlash(Toast::SUCCESS, 'Configurações salvas com sucesso!');
            } catch (\Exception $e) {
                $this->logger->error('Erro ao salvar as configurações do plugin de reserva.', ['exception' => $e->getMessage()]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao salvar as configurações. Tente novamente.');
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            $errorMessage = $this->getFirstMessageErrorByForm($form);
            $this->addFlash(Toast::ERROR, $errorMessage);
            $this->logger->warning('Formulário de configurações do plugin de reserva inválido.');
        }

        return $this->redirectToRoute('plugin.booking_manager.settings.index');
    }

    private function getFirstMessageErrorByForm(FormInterface $form): string
    {
        $errors = $form->getErrors(true);
        $firstError = $errors->current();
        return $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
    }

}