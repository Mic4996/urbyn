<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Core\Dto\Workspace\AddressDTO;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Form\Workspace\AddressFormType;
use App\Bundles\Core\Service\Workspace\AddressService;
use App\Provider\SubscriptionProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Service\GeographicService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/address', name: 'address.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class AddressController extends AbstractController
{
    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly GeographicService $geographicService,
        private readonly AddressService $addressService
    ) {}

    /**
     * Exibe a página de gerenciamento dos endereços.
     */
    #[Route(name: "index", methods: ["GET"])]
    public function index(WorkspaceProfileInterface $profile): Response
    {
        $addForm = $this->createForm(AddressFormType::class);
        $editForms = [];

        // Cria um formulário de edição para cada endereço existente
        foreach ($profile->getAddresses() as $address) {
            // Converte a entidade para um DTO antes de criar o formulário
            $addressDTO = AddressDTO::fromEntity($address);
            $id = $address->getId();
            $editForms[$id] = $this->addressService->getNamedFormAddressEdit($id, $profile->getId(), $addressDTO)->createView();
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
}
