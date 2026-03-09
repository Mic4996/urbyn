<?php

namespace App\Bundles\Plugins\Booking\Controller;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Service\Platform\PluginManager;
use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\Plugins\Booking\Form\UninstallBookingType;
use App\Bundles\Plugins\Booking\Provider\BookingProvider;
use App\Exception\UserFacingException;
use App\Repository\AbstractOrderRepository;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/uninstall', name: 'uninstall', methods: ['POST'])]
#[IsGranted(WorkspaceVoter::ACCESS)]
#[IsGranted('PLUGIN_ACCESS_BOOKING')]
class UninstallBookingController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly BookingProvider $bookingProvider,
        private readonly AbstractOrderRepository $orderRepository,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly PluginManager $pluginManager,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Request $request): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $seller = $booking->getWorkspace();

        $form = $this->createForm(UninstallBookingType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {

                    if ($booking->isActive()) {
                        throw new UserFacingException("O módulo de Reserva ainda está ativo. Desative-o nas configurações antes de realizar a desinstalação.");
                    }
                
                    if ($this->orderRepository->hasPendingOrders($seller, 'booking')) {
                        throw new UserFacingException("Você possui pedidos pendentes. Conclua ou cancele-os antes de desinstalar o plugin.");
                    }
                    $pluginKernel = $booking->getInstallation()->getPluginKernelSync();
                    $this->pluginManager->uninstall($pluginKernel, $seller);
                    $this->addFlash(
                        Toast::SUCCESS, 
                        'O ' . $pluginKernel->getName() . ' foi desinstalado e todos os dados associados foram removidos com sucesso.'
                    );
                    return $this->redirect($this->urlResolver->resolveRoute('installed_plugins.index'));
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::WARNING, $e->getMessage());
                } catch (\Throwable $e) {
                    $this->logger->error("Falha crítica na exclusão do booking de #{$seller->getId()}", [
                        'exception' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    $this->addFlash(Toast::ERROR, 'Ocorreu um erro interno ao tentar excluir seu perfil. Nossa equipe técnica foi notificada.');
                }
            } else {
                $this->addFlash(Toast::ERROR, 'Você precisa confirmar a ciência da exclusão marcando o campo obrigatório.');
            }
        }

        return $this->redirect($this->urlResolver->resolveRoute('installed_plugins.index'));
    }
}