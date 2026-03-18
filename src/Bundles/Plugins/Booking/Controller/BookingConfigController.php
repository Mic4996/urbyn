<?php

namespace App\Bundles\Plugins\Booking\Controller;

use App\Bundles\Core\Form\Plugin\PluginActivationFormType;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\Core\Validator\Workspace\Guard\Plugin\PluginStateGuard;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Bundles\Plugins\Booking\Form\BookingFeaturesFormType;
use App\Bundles\Plugins\Booking\Form\BookingLogisticsFormType;
use App\Bundles\Plugins\Booking\Form\BookingSchedulingForm;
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
        $activationForm = $this->createForm(PluginActivationFormType::class, $booking, [
            'action' => $this->generateUrl('booking_manager.settings.update_status'),
            'method' => 'POST',
            'attr' => [
                'data-turbo' => 'false',
                'class' => 'js-form-auto-submit'
            ]
        ]);
        $logisticsForm = $this->createForm(BookingLogisticsFormType::class, $booking, [
            'action' => $this->generateUrl('booking_manager.settings.update_logistics'),
            'method' => 'POST',
            'attr' => [
                'data-turbo' => 'false'
            ]
        ]);
        $featuresForm = $this->createForm(BookingFeaturesFormType::class, $booking, [
            'action' => $this->generateUrl('booking_manager.settings.update_features'),
            'method' => 'POST',
            'attr' => [
                'data-turbo' => 'false'
            ]
        ]);
        $schedulingForm = $this->createForm(BookingSchedulingForm::class, $booking, [
            'action' => $this->generateUrl('booking_manager.settings.update_scheduling'),
            'method' => 'POST',
            'attr' => [
                'data-turbo' => 'false'
            ]
        ]);
        $uninstallBookingForm = $this->createForm(UninstallBookingType::class, null, [
            'action' => $this->generateUrl('booking_manager.uninstall'),
            'method' => 'POST'
        ]);
        return $this->render('@BookingPlugin/settings.html.twig', [
            'activationForm' => $activationForm->createView(),
            'logisticsForm' => $logisticsForm->createView(),
            'featuresForm' => $featuresForm->createView(),
            'schedulingForm' => $schedulingForm->createView(),
            'uninstallBookingForm' => $uninstallBookingForm->createView(),
            'booking' => $booking
        ]);
    }

    #[Route('/update-status', name: 'update_status', methods: ['POST'])]
    public function updateStatus(
        Request $request,
        EntityManagerInterface $em,
        PluginStateGuard $pluginGuard,
        BookingConfigurationGuard $guard,
        LoggerInterface $logger
    ): Response {
        $booking = $this->bookingProvider->getBooking();
        $oldState = $booking->isActive();

        $form = $this->createForm(PluginActivationFormType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    $newState = $form->get('isActive')->getData();

                    $guard->validateSettings($booking, ['isActive' => $newState]);

                    if ($newState !== $oldState) {
                        $pluginGuard->checkTransition(
                            $booking->getWorkspace(),
                            'booking',
                            $newState
                        );
                    }

                    $em->flush();
                    $statusText = $newState ? 'ativado' : 'desativado';
                    $this->addFlash(Toast::SUCCESS, "O módulo de Reserva foi $statusText com sucesso!");
                } catch (\DomainException $e) {
                    $this->addFlash(Toast::WARNING, $e->getMessage());
                } catch (\Exception $e) {
                    $logger->error('Erro ao alterar status do Booking', ['exception' => $e->getMessage()]);
                    $this->addFlash(Toast::ERROR, 'Erro ao processar a alteração de status.');
                }
            } else {
                $this->addFlash(Toast::ERROR, $this->getFirstFormError($form) ?? 'Erro ao validar o formulário.');
            }
        }

        return $this->redirectToRoute('booking_manager.settings.index');
    }

    #[Route('/update-logistics', name: 'update_logistics', methods: ['POST'])]
    public function updateLogistics(Request $request, EntityManagerInterface $em): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $form = $this->createForm(BookingLogisticsFormType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash(Toast::SUCCESS, 'Configurações de logística atualizadas!');
        } else {
            $this->addFlash(Toast::ERROR, $this->getFirstFormError($form) ?? 'Erro ao atualizar logística.');
        }

        return $this->redirectToRoute('booking_manager.settings.index');
    }

    #[Route('/update-features', name: 'update_features', methods: ['POST'])]
    public function updateFeatures(Request $request, EntityManagerInterface $em): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $form = $this->createForm(BookingFeaturesFormType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash(Toast::SUCCESS, 'Extensões de itens do catálogo atualizados!');
        } else {
            $this->addFlash(Toast::ERROR, $this->getFirstFormError($form) ?? 'Erro ao atualizar recursos.');
        }

        return $this->redirectToRoute('booking_manager.settings.index');
    }

    #[Route('/update-scheduling', name: 'update_scheduling', methods: ['POST'])]
    public function updateScheduling(Request $request, EntityManagerInterface $em): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $form = $this->createForm(BookingSchedulingForm::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash(Toast::SUCCESS, 'Configurações de agendamento atualizadas!');
        } else {
            $this->addFlash(Toast::ERROR, $this->getFirstFormError($form) ?? 'Erro ao atualizar agendamento.');
        }

        return $this->redirectToRoute('booking_manager.settings.index');
    }
}
