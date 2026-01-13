<?php

namespace App\Bundles\Plugins\Booking\Controller\Manager;

use App\Bundles\Plugins\Booking\Form\BookingPluginSettingsFormType;
use App\Bundles\Plugins\Booking\Service\CatalogService;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Provider\WorkspaceProfileProvider;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/settings', name: 'settings.')]
#[IsGranted('WORKSPACE_ACCESS')]
class SettingsController extends AbstractController
{
    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly CatalogService $catalogService,
        private readonly LoggerInterface $logger
    ) {
        $this->workspaceProfile = $workspaceProfileProvider->getProfile();
    }

    #[Route(name: 'index', methods: ['GET'])]
    public function index(): Response
    {
       $catalog = $this->catalogService->getCatalog($this->workspaceProfile);
       $form = $this->createForm(BookingPluginSettingsFormType::class, $catalog->getSettings());
        return $this->render('@BookingPlugin/settings.html.twig',[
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

        return $this->redirectToRoute('booking_manager.settings.index');
    }

    private function getFirstMessageErrorByForm(FormInterface $form): string
    {
        $errors = $form->getErrors(true);
        $firstError = $errors->current();
        return $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
    }

}