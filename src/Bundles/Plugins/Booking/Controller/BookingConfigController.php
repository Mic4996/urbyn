<?php

namespace App\Bundles\Plugins\Booking\Controller;

use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\Core\Validator\Workspace\Guard\Plugin\PluginStateGuard;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Bundles\Plugins\Booking\Form\BookingConfigFormType;
use App\Bundles\Plugins\Booking\Form\UninstallBookingType;
use App\Bundles\Plugins\Booking\Provider\BookingProvider;
use App\Bundles\Plugins\Booking\Validator\Guard\BookingConfigurationGuard;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

#[Route(path: '/settings', name: 'settings.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
#[IsGranted('PLUGIN_ACCESS_BOOKING')]
class BookingConfigController extends AbstractController
{
    use HttpResponderTrait;

    public function __construct(
        private readonly BookingProvider $bookingProvider,
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $form = $this->createForm(BookingConfigFormType::class, $booking);
        $uninstallBookingForm = $this->createForm(UninstallBookingType::class, null, [
            'action' => $this->generateUrl('booking_manager.uninstall'),
            'method' => 'POST',
        ]);
        return $this->render('@BookingPlugin/settings.html.twig',[
            'form' => $form->createView(),
            'uninstallBookingForm' => $uninstallBookingForm->createView(),
            'booking' => $booking
        ]);
    }

    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(Request $request, EntityManagerInterface $em, PluginStateGuard $pluginGuard, LoggerInterface $logger,
    BookingConfigurationGuard $guard): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $oldState = $booking->isActive();

        $form = $this->createForm(BookingConfigFormType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    
                    $changeSet = [
                        'isActive' => $form->get('isActive')->getData(),
                        'isSchedulingEnabled' => $form->get('isSchedulingEnabled')->getData()
                    ];
                    $guard->validateSettings($booking, $changeSet);

                    // Se o gestor tentou mudar o isActive
                    if ($booking->isActive() !== $oldState) {
                        $pluginGuard->checkTransition(
                            $booking->getWorkspace(), 
                            'booking', 
                            $booking->isActive()
                        );
                    }
                    $em->flush();
                    $this->addFlash(Toast::SUCCESS, 'Configurações atualizadas com sucesso!');
                } catch (\DomainException $e) {
                    // Captura as mensagens dos validadores (ex: "Você tem reservas pendentes")
                    $this->addFlash(Toast::WARNING, $e->getMessage());
                    // Fazemos o detach para não salvar a alteração no flush se houver erro
                    $em->refresh($booking); 
                } catch (\Exception $e) {
                    $logger->error('Erro ao salvar BookingConfig', ['exception' => $e->getMessage()]);
                    $this->addFlash(Toast::ERROR, 'Erro interno ao salvar as configurações.');
                }
            } else {
                // Obter nome do erro em especifico
                $errorMessage = $this->getFirstFormError($form);
                $this->addFlash(Toast::ERROR, $errorMessage);
            }
        }

        return $this->redirectToRoute('booking_manager.settings.index');
    }

}