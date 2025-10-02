<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Manager;

use App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile\AddressDeleteAction;
use App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile\AddressSaveAction;
use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\DTO\AddressDTO;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAddress;
use App\Bundles\Workspace\AppBusinessBundle\Form\ProfileAddressFormType;
use App\Provider\SubscriptionProvider;
use App\Service\GeographicService;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    '/address',
    name: 'address.',
    defaults: [
        'context' => BusinessContext::MANAGER,
        '_business_id' => [
            'fail_route' => 'business_manager.profile.index',
            'fail_params' => ['business_id' => null]
        ]
    ],
    methods: ['GET', 'POST']
)]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class AddressController extends AbstractController
{
    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly GeographicService $geographicService,
        private readonly FormFactoryInterface $formFactory
    ) {}

    /**
     * Exibe a página de gerenciamento dos endereços.
     */
    #[Route(name: "index", methods: ["GET"])]
    public function index(CommercialAccount $commercialAccount): Response
    {
        $addForm = $this->createForm(ProfileAddressFormType::class);
        $editForms = [];

        // Cria um formulário de edição para cada endereço existente
        foreach ($commercialAccount->getAddresses() as $address) {
            // Converte a entidade para um DTO antes de criar o formulário
            $addressDTO = AddressDTO::fromEntity($address);
            $id = $address->getId();
            $editForms[$id] = $this->getNamedFormEdit($id, $addressDTO, $commercialAccount->getId())->createView();
        }

        $statesAndCitiesJson = json_encode($this->geographicService->options());
        $additionalAddressLimit = $this->subscriptionProvider->getAdditionalAddressLimit();

        return $this->render('@AppBusiness/address.html.twig', [
            'addForm' => $addForm->createView(),
            'editForms' => $editForms,
            'statesAndCitiesJson' => $statesAndCitiesJson,
            'additionalAddessLimit' => $additionalAddressLimit,
        ]);
    }

    /**
     * Remove um endereço.
     */
    #[Route("/delete", name: "delete", methods: ["POST"])]
    public function delete(
        CommercialAccount $commercialAccount,
        AddressDeleteAction $deleteAction,
        Request $request
    ): Response
    {
        // Obtém o ID do endereço do corpo da requisição POST
        $addressId = $request->request->get('addressId');
        return $deleteAction->execute($request, [
            'addressId' => $addressId, 
            'commercial_account' => $commercialAccount
        ]);
    }

    /**
     * Adiciona um novo endereço ao perfil comercial.
     */
    #[Route("/add", name: "add", methods: ["POST"])]
    public function add(CommercialAccount $commercialAccount, Request $request, AddressSaveAction $saveAction): Response
    {
        $form = $this->createForm(ProfileAddressFormType::class);
        $form->handleRequest($request);

        return $saveAction->execute($request, ['form' => $form, 'commercial_account' => $commercialAccount]);
    }

    /**
     * Atualiza um endereço existente.
     */
    #[Route("/{addressId}/edit", name: "edit", methods: ["POST"])]
    public function editAddress(CommercialAccount $commercialAccount, string $addressId, Request $request, AddressSaveAction $saveAction): Response
    {
        $addressId = (int)$addressId;
        $address = $commercialAccount->getAddresses()->filter(
            fn(CommercialAddress $a) => $a->getId() === $addressId
        )->first();

        if (!$address) {
            $this->addFlash(Toast::ERROR, "Endereço não encontrado ou você não tem permissão para editá-lo.");
            return $this->redirectToRoute('business_manager.address.index', [
                'business_id' => $commercialAccount->getId()
            ]);
        }
        
        $commercialAddressDTO = AddressDTO::fromEntity($address);
        $form = $this->getNamedFormEdit($addressId, $commercialAddressDTO,  $commercialAccount->getId());
        $form->handleRequest($request);

        return $saveAction->execute($request, ['form' => $form, 'commercial_account' => $commercialAccount, 'address' => $address]);
    }

    private function getNamedFormEdit(string $addressId, AddressDTO $addressDTO, int $businessId): FormInterface
    {
        return $this->formFactory->createNamed('address_form_edit_' . $addressId, ProfileAddressFormType::class, $addressDTO, [
            'action' => $this->generateUrl('business_manager.address.edit', [
                'business_id' => $businessId,
                'addressId' => $addressId
            ]),
            'form_prefix' => 'address_form_edit_' . $addressId,
        ]);
    }

}
