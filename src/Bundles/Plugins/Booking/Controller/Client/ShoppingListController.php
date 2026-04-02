<?php

namespace App\Bundles\Plugins\Booking\Controller\Client;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\PaymentBundle\Checkout\Registry\CheckoutValidatorRegistry;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\ShoppingListItem;
use App\Bundles\Plugins\Booking\Provider\BookingClientProvider;
use App\Bundles\Plugins\Booking\Service\CatalogService;
use App\Bundles\Plugins\Booking\Service\ShoppingListItemFormFactory;
use App\Bundles\Plugins\Booking\Service\ShoppingListService;
use App\Context\AccessContext;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

use function Symfony\Component\String\u;

#[Route('/shopping-list', name: 'shopping_list.')]
class ShoppingListController extends AbstractController
{
    use HttpResponderTrait;

    public function __construct(
        private readonly CatalogService $catalogService,
        private readonly ShoppingListItemFormFactory $listItemFormFactory,
        private readonly ShoppingListService $shoppingListService,
        private readonly BookingClientProvider $bookingProvider,
        private readonly CheckoutValidatorRegistry $checkoutValidator,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(
        WorkspaceProfile $profile
    ): Response {
        $booking = $this->bookingProvider->getBooking($profile);
        $shoppingList = $this->shoppingListService->getShoppingList($booking);
        
        $deleteForms = [];
        $editForms = [];

        if ($shoppingList) {
            foreach ($shoppingList->getItems() as $item) {
                $deleteForms[$item->getId()] = $this->listItemFormFactory->createNamedItemRemoveForm(
                    $item->getId(), $profile->getSlug())->createView();
                $editForms[$item->getId()] = $this->listItemFormFactory->createNamedItemUpdateForm(
                    $item, $booking)->createView();
            }
        }
        // O Manager executa a infraestrutura (Contas) E as regras do Plugin
        $validation = $this->checkoutValidator->validateAll(
            $shoppingList, $this->generateUrl("booking_client.shopping_list.index", [
                'workspace_profile_slug' => $profile->getSlug()
            ])
        );

        return $this->render('@BookingPlugin/client/list.html.twig', [
            'workspaceProfile' => $profile,
            'shoppingList' => $shoppingList,
            'deleteForms' => $deleteForms,
            'editForms' => $editForms,
            'booking' => $booking,
            'validation' => $validation
        ]);
    }

    #[Route(
        '/{item}/add-item',
        name: 'add_item',
        defaults: [
            'context' => AccessContext::CLIENT,
            '_item' => [
                'fail_route' => 'booking_client.catalog.index',
                'fail_params' => ['workspace_profile_slug' => null]
            ]
        ],
        methods: ['POST']
    )]
    public function addToList(
        WorkspaceProfile $profile, 
        Item $item, 
        Request $request
    ): Response {
        $catalog = $this->bookingProvider->getCatalog($profile);
        
        if (!$item || $item->getCatalog() !== $catalog) {
            return $this->redirectWithError('Item não encontrado ou não pertence a este catálogo.', $profile);
        }

        $booking = $this->bookingProvider->getBooking($profile);
        $form = $this->listItemFormFactory->createNamedItemAddForm($item->getId(), $item, $booking);
        $form->handleRequest($request);

        // Lógica de Redirecionamento Dinâmico (Sua sugestão aplicada)
        $workspaceSlug = $profile->getSlug();
        $indexUrl = $this->generateUrl('booking_client.catalog.index', ['workspace_profile_slug' => $workspaceSlug]);
        
        $targetUrl = (function() use ($request, $indexUrl) {
            $targetPath = $request->query->get('path');
            // Validação: Começa com / e não é esquema de protocolo (//)
            if ($targetPath && str_starts_with($targetPath, '/') && !str_contains($targetPath, '//')) {
                return $targetPath;
            }
            return $indexUrl;
        })();

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    $this->shoppingListService->addItem($form, $item, $catalog);
                    $itemName = u($item->getName())->truncate(40, '...')->toString();
                    // Mensagem personalizada com HTML para destaque
                    $message = sprintf(
                        'Item <span class="font-bold underline decoration-2 decoration-emerald-500/30">%s</span> adicionado com sucesso!',
                        $itemName
                    );

                    $this->addFlash(Toast::SUCCESS, $message);
                    
                    // Redireciona para a URL calculada (path ou index)
                    return $this->redirect($targetUrl);
                    
                } catch (UserFacingException $e) {
                    return $this->redirectWithError($e->getMessage(), $profile);
                } catch (\Exception $e) {
                    $this->logger->error('Erro ao adicionar item à lista.', [
                        'exception' => $e,
                        'profile_id' => $profile->getId(),
                        'bookable_item_id' => $item->getId(),
                    ]);
                    return $this->redirectWithError("Não foi possível adicionar o item a lista.", $profile);
                }
            } else {
                return $this->redirectWithError(
                    $this->getFirstFormError($form) ?? 'Não foi possível adicionar o item a lista.',
                    $profile
                );
            }   
        }

        return $this->redirect($targetUrl);
    }

    #[Route(
        '/{item}/remove-item',
        name: 'remove_item',
        defaults: [
            'context' => AccessContext::CLIENT,
            '_item' => [
                'fail_route' => 'booking_client.shopping_list.index',
                'fail_params' => ['workspace_profile_slug' => null]
            ]
        ],
        methods: ['POST']
    )]
    public function removeItem(
        Request $request,
        WorkspaceProfile $profile,
        ShoppingListItem $item
    ): Response {

        $form = $this->listItemFormFactory->createNamedItemRemoveForm($item->getId(), $profile->getSlug());
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    $booking = $this->bookingProvider->getBooking($profile);
                    $this->shoppingListService->removeItem($item, $booking);
                    
                    $this->addFlash(Toast::SUCCESS, 'Item removido com sucesso.');
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                }
            }else{
                $this->addFlash(Toast::ERROR, 'Não foi possível atualizar o item, tente novamente.');
            }
        }else{
            $this->addFlash(Toast::ERROR, 'Não foi possível remover o item.');
        }

        return $this->redirectToRoute('booking_client.shopping_list.index', [
            'workspace_profile_slug' => $profile->getSlug()
        ]);
    }

    #[Route(
        '/{item}/update-item',
        name: 'update_item',
        defaults: [
            'context' => AccessContext::CLIENT,
            '_item' => [
                'fail_route' => 'booking_client.shopping_list.index',
                'fail_params' => ['workspace_profile_slug' => null]
            ]
        ],
        methods: ['POST']
    )]
    public function updateItem(
        Request $request,
        WorkspaceProfile $profile,
        ShoppingListItem $item
    ): Response {

        $booking = $this->bookingProvider->getBooking($profile);
        $form = $this->listItemFormFactory->createNamedItemUpdateForm(
            $item, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    $this->shoppingListService->updateItem($form, $item, $booking);
                    $this->addFlash(Toast::SUCCESS, 'Item atualizado com sucesso.');
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                }
            }else{
                $this->addFlash(Toast::ERROR, 'Token de segurança inválido.');
            }
        }else{
            $this->addFlash(Toast::ERROR, 'Não foi possível atualizar o item.');
        }

        return $this->redirectToRoute('booking_client.shopping_list.index', [
            'workspace_profile_slug' => $profile->getSlug()
        ]);
    }

    private function redirectWithError(string $message, WorkspaceProfile $profile): Response
    {
        $this->addFlash(Toast::ERROR, $message);
        return $this->redirectToRoute('booking_client.catalog.index', [
            'workspace_profile_slug' => $profile->getSlug()
        ]);
    }

}