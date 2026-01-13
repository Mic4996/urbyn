<?php

namespace App\Bundles\Core\Controller\Workspace;

use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Dto\Workspace\AddressDTO;
use App\Bundles\Core\Entity\Workspace\Address;
use App\Bundles\Core\Form\Workspace\AddressFormType;
use App\Bundles\Core\Service\Workspace\AddressService;
use App\Exception\UserFacingException;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/workspace-address', name: 'workspace_address.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class WorkspaceAddressController extends AbstractController
{
    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly AddressService $addressService
    ) {
    }

    private function getWorkspaceProfile(): WorkspaceProfileInterface
    {
        $profile = $this->workspaceProfileProvider->getProfile();
        if ($profile === null) {
            throw new UserFacingException('Nenhum perfil de workspace encontrado.');
        }
        return $profile;
    }

    /**
     * Atualiza um endereço existente.
     */
    #[Route("/{id}/edit", name: "edit", methods: ["POST"])]
    public function edit(Request $request, Address $address): Response
    {
        $returnUrl = $this->generateUrl('app_user.subscription'); // fallback
        try {
            $profile = $this->getWorkspaceProfile();
            $returnUrl = $this->urlResolver->resolveRoute("address.index", [
                'workspace_profile_id' => $profile->getId()
            ]);

            // Validar endereço
            $address = $this->findAndValidateAddress($profile, $address);
            $addressDTO = AddressDTO::fromEntity($address);
            $form = $this->addressService->getNamedFormAddressEdit(
                $address->getId(), 
                $profile->getId(),
                $addressDTO
            );
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $addressDTO = $form->getData();
                $this->addressService->update($addressDTO, $profile, $address);

                // Messagem de sucesso
                $this->addFlash(Toast::SUCCESS, "Endereço atualizado com sucesso.");
                return $this->redirect($returnUrl);

            } elseif ($form->isSubmitted() && !$form->isValid()) {

                $errors = $form->getErrors(true);
                $firstError = $errors->current();
                $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
                $this->addFlash(Toast::ERROR, $errorMessage);
            }
            
        } catch (UserFacingException $e) {
            $this->addFlash(Toast::ERROR, $e->getMessage());
        } catch (\Throwable $th) {
            $this->addFlash(Toast::ERROR, "Erro inesperado ao atualizar o endereço.");
        }

        return $this->redirect($returnUrl);
    }

    /**
     * Adiciona um novo endereço ao perfil de trabalho.
     */
    #[Route("/create", name: "create", methods: ["POST"])]
    public function create(Request $request): Response|AddressDTO
    {

        $returnUrl = $this->generateUrl('app_user.subscription'); // fallback
        try {
            $profile = $this->getWorkspaceProfile();
            $returnUrl = $this->urlResolver->resolveRoute("address.index", [
                'workspace_profile_id' => $profile->getId()
            ]);

            $multiAddressAccess = $this->subscriptionProvider->getFeatureAccess('multi_address_access');

            // O +1 considera o endereço base que todo workspace tem direito
            $limit = $multiAddressAccess->getLimit() + 1; 

            if ($profile->getAddresses()->count() >= $limit) {
                $this->addFlash(Toast::INFO, 'Você atingiu o limite de endereços permitidos para sua assinatura.');
                return $this->redirect($returnUrl);
            }

            $form = $this->createForm(AddressFormType::class);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                
                /** @var AddressDTO $addressDTO */
                $addressDTO = $form->getData();
                $this->addressService->create($addressDTO, $profile);

                // Messagem de sucesso
                $this->addFlash(Toast::SUCCESS, "Endereço criado com sucesso.");
                return $this->redirect($returnUrl);

            } elseif ($form->isSubmitted() && !$form->isValid()) {

                $errors = $form->getErrors(true);
                $firstError = $errors->current();
                $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
                $this->addFlash(Toast::ERROR, $errorMessage);
            }
            
        } catch (UserFacingException $e) {
            $this->addFlash(Toast::ERROR, $e->getMessage());
        } catch (\Throwable $th) {
            $this->addFlash(Toast::ERROR, "Erro inesperado ao criar o endereço.");
        }

        return $this->redirect($returnUrl);
    }

    /**
     * Remove um endereço de perfil de trabalho
     */
    #[Route("/delete/{id}", name: "delete", methods: ["POST"])]
    public function delete(Request $request, Address $address): Response
    {
        $returnUrl = $this->generateUrl('app_user.subscription'); // fallback
        try {
            $profile = $this->getWorkspaceProfile();
            $returnUrl = $this->urlResolver->resolveRoute("address.index", [
                'workspace_profile_id' => $profile->getId()
            ]);

            $address = $this->findAndValidateAddress($profile, $address);
            $this->validateCsrfToken($request, $address);
            $this->addressService->delete($address);

            // Messagem de sucesso
            $this->addFlash(Toast::SUCCESS, "Endereço removido com sucesso.");
            return $this->redirect($returnUrl);
            
        } catch (UserFacingException $e) {
            $this->addFlash(Toast::ERROR, $e->getMessage());
        } catch (\Throwable $th) {
            $this->addFlash(Toast::ERROR, "Erro inesperado ao remover o endereço.");
        }

        return $this->redirect($returnUrl);
    }

    private function findAndValidateAddress(WorkspaceProfileInterface $profile, Address $address): Address
    {
        $address = $profile->getAddresses()->filter(
            fn(Address $a) => $a->getId() === $address->getId()
        )->first();

        if (!$address instanceof Address) {
            throw new UserFacingException("Endereço não encontrado ou não pertence ao seu perfil.");
        }
        
        return $address;
    }

    private function validateCsrfToken(Request $request, Address $address): void
    {
        $submittedToken = $request->request->get('_token');
        $expectedTokenId = 'delete' . $address->getId();
        
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken($expectedTokenId, $submittedToken))) {
            throw new UserFacingException("Token de segurança inválido. Tente novamente.");
        }
    }
}