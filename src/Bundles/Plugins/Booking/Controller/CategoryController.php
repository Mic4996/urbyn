<?php

namespace App\Bundles\Plugins\Booking\Controller;

use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\Plugins\Booking\Entity\Category;
use App\Bundles\Plugins\Booking\Form\CategoryBannerType;
use App\Bundles\Plugins\Booking\Form\CategoryType;
use App\Bundles\Plugins\Booking\Provider\BookingProvider;
use App\Bundles\Plugins\Booking\Repository\CategoryRepository;
use App\Bundles\Plugins\Booking\Service\CategoryService;
use App\Form\Type\DeleteType;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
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
        private readonly CategoryRepository $categoryRepository,
        private readonly CategoryService $categoryService // Injetando o serviço
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $categories = $this->categoryRepository->findTreeByCatalog($booking->getCatalog());
        $deleteForms = [];
    
        // Função recursiva para criar forms para toda a árvore
        $this->createDeleteForms($categories, $deleteForms);

        return $this->render('@BookingPlugin/categories/index.html.twig', [
            'categories' => $categories,
            'booking' => $booking,
            'deleteForms' => $deleteForms
        ]);
    }

    private function createDeleteForms(array $categories, array &$deleteForms): void
    {
        foreach ($categories as $category) {
            $deleteForms[$category->getId()] = $this->createForm(DeleteType::class, null, [
                'action' => $this->generateUrl('booking_manager.categories.delete', ['id' => $category->getId()]),
            ])->createView();

            if (!empty($category->getChildren())) {
                $this->createDeleteForms($category->getChildren()->toArray(), $deleteForms);
            }
        }
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $category = new Category();
        $category->setCatalog($booking->getCatalog());

        // Categoria Principal: parent é nulo, ícone é permitido
        $form = $this->createForm(CategoryType::class, $category, [
            'action' => $this->generateUrl('booking_manager.categories.new'),
            'catalog' => $booking->getCatalog(),
            'is_sub' => false
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->categoryService->addCategory($booking->getCatalog(), $form, $request);
            $this->addFlash(Toast::SUCCESS, 'Categoria principal criada!');
            return $this->redirectToRoute('booking_manager.categories.index');
        }

        return $this->renderForm('@BookingPlugin/categories/new_category.html.twig', $form, $category, true);
    }

    #[Route('/{id}/sub/new', name: 'sub_new', methods: ['GET', 'POST'])]
    public function newSub(Request $request, Category $parent): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $category = new Category();
        $category->setCatalog($booking->getCatalog());
        $category->setParent($parent); // Seta o pai automaticamente

        // Subcategoria: parent é travado, ícone é removido/desabilitado
        $form = $this->createForm(CategoryType::class, $category, [
            'catalog' => $booking->getCatalog(),
            'is_sub' => true
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->categoryService->addCategory($booking->getCatalog(), $form, $request);
            $this->addFlash(Toast::SUCCESS, 'Subcategoria adicionada!');
            return $this->redirectToRoute('booking_manager.categories.index');
        }

        return $this->renderForm('@BookingPlugin/categories/new_category.html.twig', $form, $category, true);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category): Response
    {
        $booking = $this->bookingProvider->getBooking();
        if ($category->getCatalog() !== $booking->getCatalog()) {
            throw $this->createAccessDeniedException();
        }

        $isSub = $category->getParent() !== null;

        $form = $this->createForm(CategoryType::class, $category, [
            'catalog' => $booking->getCatalog(),
            'is_sub' => $isSub
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->categoryService->updateCategory($category, $form, $request);
            $this->addFlash(Toast::SUCCESS, 'Categoria atualizada!');
            return $this->redirectToRoute('booking_manager.categories.index');
        }

        return $this->renderForm('@BookingPlugin/categories/new_category.html.twig', $form, $category, false);
    }

    // Helper para evitar repetição de render
    private function renderForm($template, $form, $category, $isNew) {
        return $this->render($template, [
            'form' => $form->createView(),
            'category' => $category,
            'isNew' => $isNew,
            'isSub' => $category->getParent() !== null
        ]);
    }

    #[Route('/{id}/banner', name: 'banner_edit', methods: ['GET', 'POST'])]
    public function banner(Request $request, Category $category): Response
    {
        $booking = $this->bookingProvider->getBooking();
        
        // Verificação de segurança
        if ($category->getCatalog() !== $booking->getCatalog()) {
            throw $this->createAccessDeniedException();
        }

        // Usaremos um formulário simplificado ou o próprio CategoryType 
        // configurado para exibir APENAS o bannerFile
        $form = $this->createForm(CategoryBannerType::class, $category);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->categoryService->updateBanner($category, $form, $request);
            $this->addFlash(Toast::SUCCESS, 'Banner atualizado com sucesso!');
            return $this->redirectToRoute('booking_manager.categories.index');
        }

        return $this->render('@BookingPlugin/categories/banner_category.html.twig', [
            'form' => $form->createView(),
            'category' => $category,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(Request $request, Category $category): Response
    {
        $booking = $this->bookingProvider->getBooking();

        // Verificação de segurança de propriedade
        if ($category->getCatalog() !== $booking->getCatalog()) {
            $this->addFlash(Toast::ERROR, 'Ação não permitida.');
            return $this->redirectToRoute('booking_manager.categories.index');
        }

        // Criamos o form passando a mesma action para bater o contexto do CSRF
        $form = $this->createForm(DeleteType::class, null, [
            'action' => $this->generateUrl('booking_manager.categories.delete', ['id' => $category->getId()]),
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->categoryService->deleteCategory($category);
                $this->addFlash(Toast::SUCCESS, 'Categoria removida permanentemente.');
            } catch (\Exception $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
            }
        } else {
            $this->addFlash(Toast::ERROR, 'Falha na validação de segurança (CSRF). Tente novamente.');
        }

        return $this->redirectToRoute('booking_manager.categories.index');
    }
}