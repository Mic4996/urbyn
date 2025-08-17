<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Form\ProfileAddressFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Service\GeographicService;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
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
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe a página de gerenciamento dos endereços.
     */
    #[Route("/address", name: "address", methods: ["GET"])]
    public function addresses(Request $request): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        $form = $this->createForm(ProfileAddressFormType::class);
        $statesAndCitiesJson = json_encode($this->geographicService->options());

        return $this->render('@AppBusiness/business_profile/address.html.twig', [
            'commercial_account' => $commercialAccount,
            'form' => $form->createView(),
            'statesAndCitiesJson' => $statesAndCitiesJson,
        ]);
    }

    // rota post para adicionar endereço
    /**
     * Adiciona um novo endereço ao perfil comercial.
     */
    #[Route("/address/add", name: "address_add", methods: ["POST"])]
    public function addAddress(Request $request): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        $form = $this->createForm(ProfileAddressFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Lógica para adicionar o endereço
            $address = $form->getData();
            $commercialAccount->addAddress($address);

            try {
                $this->businessContext->save($commercialAccount);
                $this->addFlash(Toast::SUCCESS, 'Endereço adicionado com sucesso!');
            } catch (\Exception $e) {
                $this->logger->error('Erro ao adicionar endereço: ' . $e->getMessage());
                $this->addFlash(Toast::ERROR, 'Não foi possível adicionar o endereço.');
            }
        } else {
            $errors = $form->getErrors(true);
            $firstError = $errors->current();
            $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
            $this->addFlash(Toast::ERROR, $errorMessage);
            $this->logger->error('Formulário de endereço inválido.', ['errors' => $errors]);
        }

        return $this->redirectToRoute('app_business.address');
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
