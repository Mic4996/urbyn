<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile\AddressDeleteAction;
use App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile\AddressSaveAction;
use App\Bundles\Workspace\AppBusinessBundle\DTO\AddressDTO;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAddress;
use App\Bundles\Workspace\AppBusinessBundle\Form\ProfileAddressFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Service\GeographicService;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class ProfileAddressController extends AbstractController
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly GeographicService $geographicService,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe a página de gerenciamento dos endereços.
     */
    #[Route("/address", name: "address", methods: ["GET"])]
    public function addresses(): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        $addForm = $this->createForm(ProfileAddressFormType::class);
        $editForms = [];

        // Cria um formulário de edição para cada endereço existente
        foreach ($commercialAccount->getAddresses() as $address) {
            // Converte a entidade para um DTO antes de criar o formulário
            $addressDTO = AddressDTO::fromEntity($address);
            $id = $address->getId();
            $editForms[$id] = $this->getNamedFormEdit($id, $addressDTO)->createView();
        }

        $statesAndCitiesJson = json_encode($this->geographicService->options());
        $additionalAddressLimit = $this->businessContext->getAdditionalAddressLimit();

        return $this->render('@AppBusiness/business_profile/address.html.twig', [
            'addForm' => $addForm->createView(),
            'editForms' => $editForms,
            'statesAndCitiesJson' => $statesAndCitiesJson,
            'additionalAddessLimit' => $additionalAddressLimit,
        ]);
    }

   
    /**
     * Remove um endereço.
     */
    #[Route("/address/delete", name: "address_delete", methods: ["POST"])]
    public function deleteAddress(
        AddressDeleteAction $deleteAction,
        Request $request
    ): Response
    {
        // Obtém o ID do endereço do corpo da requisição POST
        $addressId = $request->request->get('addressId');
        return $deleteAction->execute($request, [
            'addressId' => $addressId,
        ]);
    }

    /**
     * Adiciona um novo endereço ao perfil comercial.
     */
    #[Route("/address/add", name: "address_add", methods: ["POST"])]
    public function addAddress(Request $request, AddressSaveAction $saveAction): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        $form = $this->createForm(ProfileAddressFormType::class);
        $form->handleRequest($request);

        return $saveAction->execute($request, ['form' => $form, 'account' => $commercialAccount]);
    }

    /**
     * Atualiza um endereço existente.
     */
    #[Route("/address/{addressId}/edit", name: "address_edit", methods: ["POST"])]
    public function editAddress(string $addressId, Request $request, AddressSaveAction $saveAction): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        $addressId = (int)$addressId;
        $address = $commercialAccount->getAddresses()->filter(
            fn(CommercialAddress $a) => $a->getId() === $addressId
        )->first();

        if (!$address) {
            $this->addFlash(Toast::ERROR, "Endereço não encontrado ou você não tem permissão para editá-lo.");
            return $this->redirectToRoute('app_business.address');
        }
        
        $commercialAddressDTO = AddressDTO::fromEntity($address);
        $form = $this->getNamedFormEdit($addressId, $commercialAddressDTO);
        $form->handleRequest($request);

        return $saveAction->execute($request, ['form' => $form, 'account' => $commercialAccount, 'address' => $address]);
    }

    private function getNamedFormEdit(string $addressId, AddressDTO $addressDTO): FormInterface
    {
        return $this->formFactory->createNamed('address_form_edit_' . $addressId, ProfileAddressFormType::class, $addressDTO, [
            'action' => $this->generateUrl('app_business.address_edit', ['addressId' => $addressId]),
            'form_prefix' => 'address_form_edit_' . $addressId,
        ]);
    }
    
    /**
     * Obtém o perfil comercial ou adiciona um flash e retorna nulo se não encontrado.
     */
    private function getCommercialAccountOrRedirect(): ?CommercialAccount
    {
        $commercialAccount = $this->businessContext->getCommercialAccount();
        if ($commercialAccount === null) {
            $this->logger->error('CommercialAccount nulo após a requisição.');
            $this->addFlash(Toast::ERROR, 'Não foi possível acessar seu perfil comercial.');
        }

        return $commercialAccount;
    }
}
