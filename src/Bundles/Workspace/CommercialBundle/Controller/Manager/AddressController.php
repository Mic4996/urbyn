<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\CommercialBundle\Action\AddressDeleteAction;
use App\Bundles\Workspace\CommercialBundle\Action\AddressSaveAction;
use App\Bundles\Workspace\CommercialBundle\DTO\AddressDTO;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAddress;
use App\Bundles\Workspace\CommercialBundle\Form\ProfileAddressFormType;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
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

#[Route('/address', name: 'address.')]
#[IsGranted('WORKSPACE_ACCESS')]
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
    public function index(WorkspaceProfileInterface $profile): Response
    {
        $addForm = $this->createForm(ProfileAddressFormType::class);
        $editForms = [];

        // Cria um formulário de edição para cada endereço existente
        foreach ($profile->getAddresses() as $address) {
            // Converte a entidade para um DTO antes de criar o formulário
            $addressDTO = AddressDTO::fromEntity($address);
            $id = $address->getId();
            $editForms[$id] = $this->getNamedFormEdit($id, $addressDTO, $profile->getId())->createView();
        }

        $statesAndCitiesJson = json_encode($this->geographicService->options());
        $multiAddressAccess = $this->subscriptionProvider->getFeatureAccess('multi_address_access');

        return $this->render('@WorkspaceCommercial/address.html.twig', [
            'addForm' => $addForm->createView(),
            'editForms' => $editForms,
            'statesAndCitiesJson' => $statesAndCitiesJson,
            'multiAddressAccess' => $multiAddressAccess,
        ]);
    }

    /**
     * Remove um endereço.
     */
    #[Route("/delete", name: "delete", methods: ["POST"])]
    public function delete(
        WorkspaceProfileInterface $profile,
        AddressDeleteAction $deleteAction,
        Request $request
    ): Response
    {
        // Obtém o ID do endereço do corpo da requisição POST
        $addressId = $request->request->get('addressId');
        return $deleteAction->execute($request, [
            'addressId' => $addressId, 
            'commercial_account' => $profile
        ]);
    }

    /**
     * Adiciona um novo endereço ao perfil comercial.
     */
    #[Route("/add", name: "add", methods: ["POST"])]
    public function add(WorkspaceProfileInterface $profile, Request $request, AddressSaveAction $saveAction): Response
    {
        $multiAddressAccess = $this->subscriptionProvider->getFeatureAccess('multi_address_access');
        if($profile->getAddresses()->count() === $multiAddressAccess->getLimit() + 1){
            $this->addFlash(Toast::INFO, 'Limite de cadastro de endereços atingido.');
            return $this->redirectToRoute('commercial_manager.address.index', [
                'workspace_profile_id' => $profile->getId()
            ]);
        }

        $form = $this->createForm(ProfileAddressFormType::class);
        $form->handleRequest($request);

        return $saveAction->execute($request, ['form' => $form, 'commercial_account' => $profile]);
    }

    /**
     * Atualiza um endereço existente.
     */
    #[Route("/{addressId}/edit", name: "edit", methods: ["POST"])]
    public function editAddress(WorkspaceProfileInterface $profile, string $addressId, Request $request, AddressSaveAction $saveAction): Response
    {
        $addressId = (int)$addressId;
        $address = $profile->getAddresses()->filter(
            fn(CommercialAddress $a) => $a->getId() === $addressId
        )->first();

        if (!$address) {
            $this->addFlash(Toast::ERROR, "Endereço não encontrado ou você não tem permissão para editá-lo.");
            return $this->redirectToRoute('commercial_manager.address.index', [
                'workspace_profile_id' => $profile->getId()
            ]);
        }
        
        $commercialAddressDTO = AddressDTO::fromEntity($address);
        $form = $this->getNamedFormEdit($addressId, $commercialAddressDTO, $profile->getId());
        $form->handleRequest($request);

        return $saveAction->execute($request, ['form' => $form, 'commercial_account' => $profile, 'address' => $address]);
    }

    private function getNamedFormEdit(string $addressId, AddressDTO $addressDTO, int $businessId): FormInterface
    {
        return $this->formFactory->createNamed('address_form_edit_' . $addressId, ProfileAddressFormType::class, $addressDTO, [
            'action' => $this->generateUrl('commercial_manager.address.edit', [
                'workspace_profile_id' => $businessId,
                'addressId' => $addressId
            ]),
            'form_prefix' => 'address_form_edit_' . $addressId,
        ]);
    }

}
