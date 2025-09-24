<?php

namespace App\Bundles\PluginsBundle\Controller\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\Booking;
use App\Bundles\PluginsBundle\Enum\Booking\BookingStatus;
use App\Bundles\PluginsBundle\Form\Booking\BookingType;
use App\Bundles\PluginsBundle\Repository\Booking\BookableItemRepository;
use App\Bundles\PluginsBundle\Repository\Booking\BookingRepository;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\Context\UserContext;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
#[Route('/panel/plugins/booking', name: 'booking_manager.booking.')]
#[IsGranted('ROLE_USER')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class BookingController extends AbstractController
{

    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly BookableItemRepository $bookableItemRepository,
        private readonly EntityManagerInterface $em,
        private readonly UserContext $userContext,
        private readonly BookingRepository $bookingRepository
    ) {
        $this->workspaceProfile = $workspaceProfileResolverRegistry->resolveForCurrentUser();
    }

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->userContext->getUser();

        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login'); // Ou outra rota de erro
        }

        $bookings = $this->bookingRepository->findBy(['user' => $user]);

        return $this->render('@Plugin/booking/booking/index.html.twig', [
            'bookings' => $bookings,
        ]);
    }

    #[Route('/new/{item_id}', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, int $item_id): Response
    {
        $item = $this->em->getRepository(\App\Bundles\PluginsBundle\Entity\Booking\BookableItem::class)->find($item_id);

        if (!$item) {
            throw $this->createNotFoundException('Item reservável não encontrado.');
        }

        $booking = new Booking();
        $booking->setBookableItem($item);
        $booking->setStatus(BookingStatus::PENDING);
        $booking->setUser($this->userContext->getUser());

        $form = $this->createForm(BookingType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->bookingRepository->save($booking, true);

            $this->addFlash('success', 'Reserva criada com sucesso!');

            return $this->redirectToRoute('plugin.booking_manager.booking.index');
        }

        return $this->render('@Plugin/booking/booking/new.html.twig', [
            'form' => $form,
            'item' => $item,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Booking $booking): Response
    {
        $form = $this->createForm(BookingType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->bookingRepository->save($booking, true);

            $this->addFlash('success', 'Reserva atualizada com sucesso!');

            return $this->redirectToRoute('plugin.booking_manager.booking.index');
        }

        return $this->render('@Plugin/booking/booking/edit.html.twig', [
            'booking' => $booking,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'delete', methods: ['POST'])]
    public function delete(Request $request, Booking $booking): Response
    {
        if ($this->isCsrfTokenValid('delete' . $booking->getId(), $request->request->get('_token'))) {
            $this->bookingRepository->remove($booking, true);
            $this->addFlash('success', 'Reserva removida com sucesso!');
        }

        return $this->redirectToRoute('plugin.booking_manager.booking.index');
    }
}
