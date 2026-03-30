<?php

namespace App\Bundles\Plugins\Booking\Controller;

use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\Plugins\Booking\Entity\Category;
use App\Bundles\Plugins\Booking\Form\CategoryType;
use App\Bundles\Plugins\Booking\Provider\BookingProvider;
use App\Bundles\Plugins\Booking\Repository\CategoryRepository;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/categories', name: 'categories.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
#[IsGranted('PLUGIN_ACCESS_BOOKING')]
class CategoryController extends AbstractController
{
    use HttpResponderTrait;

    public function __construct(
        private readonly BookingProvider $bookingProvider,
        private readonly CategoryRepository $categoryRepository
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $booking = $this->bookingProvider->getBooking();
        
        // Buscamos a árvore organizada (Pai > Filhos)
        $categories = $this->categoryRepository->findTreeByCatalog($booking->getCatalog());

        return $this->render('@BookingPlugin/categories/index.html.twig', [
            'categories' => $categories,
            'booking' => $booking
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function form(Request $request, EntityManagerInterface $em, ?Category $category = null): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $isNew = !$category;

        if ($isNew) {
            $category = new Category();
            $category->setCatalog($booking->getCatalog());
        }

        // Segurança: Garantir que a categoria pertence ao catálogo do lojista
        if (!$isNew && $category->getCatalog() !== $booking->getCatalog()) {
            throw $this->createAccessDeniedException('Esta categoria não pertence ao seu catálogo.');
        }

        $form = $this->createForm(CategoryType::class, $category, [
            'catalog' => $booking->getCatalog()
        ]);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // TODO: Aqui entraria a lógica do seu ImageManager para processar iconFile e bannerFile
            // que seriam campos 'mapped' => false no CategoryType.
            
            $em->persist($category);
            $em->flush();

            $this->addFlash(Toast::SUCCESS, $isNew ? 'Categoria criada com sucesso!' : 'Categoria atualizada!');
            
            return $this->redirectToRoute('booking_manager.categories.index');
        }

        return $this->render('@BookingPlugin/categories/form.html.twig', [
            'form' => $form->createView(),
            'category' => $category,
            'booking' => $booking,
            'isNew' => $isNew
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(Request $request, Category $category, EntityManagerInterface $em): Response
    {
        $booking = $this->bookingProvider->getBooking();

        // Segurança: Validar CSRF e posse
        if ($category->getCatalog() !== $booking->getCatalog()) {
             $this->addFlash(Toast::ERROR, 'Ação não permitida.');
             return $this->redirectToRoute('booking_manager.categories.index');
        }

        if ($this->isCsrfTokenValid('delete_category_'.$category->getId(), $request->request->get('_token'))) {
            $em->remove($category);
            $em->flush();
            $this->addFlash(Toast::SUCCESS, 'Categoria removida permanentemente.');
        }

        return $this->redirectToRoute('booking_manager.categories.index');
    }
}