<?php

namespace App\Controller\_User;

use App\DTO\User\AddressDTO;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Form\User\UserAddressFormType;
use App\Helper\RedirectHelper;
use App\Service\GeographicService;
use App\Service\User\AddressManager;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/app/me')]
#[IsGranted('ROLE_USER')]
class UserAddressController extends AbstractController
{
    public function __construct(
        private readonly AddressManager $addressManager,
        private readonly GeographicService $geographicService,
        private readonly RedirectHelper $redirectHelper,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe o formulário de endereço do usuário.
     */
    #[Route('/address', name: 'app_user.address', methods: ['GET'])]
    public function address(Request $request): Response
    {
        $user = $this->getUserOrRedirect();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }

        // Salva a URL de redirecionamento, se houver
        $this->redirectHelper->save($request);

        $form = $this->createAddressForm($user);
        $statesAndCitiesJson = json_encode($this->geographicService->options());

        return $this->render("user/address.html.twig", [
            'form' => $form->createView(),
            'statesAndCitiesJson' => $statesAndCitiesJson,
        ]);
    }

    /**
     * Processa a submissão do formulário de endereço.
     */
    #[Route('/address/update', name: 'app_user.address_update', methods: ['POST'])]
    public function updateAddress(Request $request): Response
    {
        $user = $this->getUserOrRedirect();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }

        $existingAddress = $this->addressManager->getAddress($user);
        $addressDto = AddressDTO::createFromEntity($existingAddress);
        $form = $this->createForm(UserAddressFormType::class, $addressDto);
        $form->handleRequest($request);

        $sucessUpdate = false;
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $isNewAddress = ($existingAddress === null);
                $this->addressManager->update($user, $addressDto);
                $message = $isNewAddress
                    ? 'Endereço adicionado com sucesso!'
                    : 'Endereço atualizado com sucesso!';
                
                $this->addFlash(Toast::SUCCESS, $message);
                $sucessUpdate = true;
            } catch (UserFacingException $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
                $this->logger->warning('Erro de usuário ao salvar endereço.', ['user_id' => $user->getId(), 'error' => $e->getMessage()]);
            } catch (\Throwable $e) {
                $this->logger->error('Erro inesperado ao salvar endereço.', ['user_id' => $user->getId(), 'error' => $e->getMessage()]);
                $this->addFlash(Toast::ERROR, "Ocorreu um erro ao salvar o seu endereço.");
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            $errors = $form->getErrors(true);
            $firstError = $errors->current();
            $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
            $this->addFlash(Toast::ERROR, $errorMessage);
            $this->logger->warning('Formulário de endereço inválido.', ['errors' => $errors, 'user_id' => $user->getId()]);
        }

        if ($sucessUpdate && $this->redirectHelper->hasRedirect()) {
            $redirectUrl = $this->redirectHelper->consume();
            if ($redirectUrl !== null) {
                return $this->redirect($redirectUrl);
            }
        }
        
        return $this->redirectToRoute('app_user.address');
    }

    /**
     * Cria o formulário de endereço para o usuário.
     */
    private function createAddressForm(User $user): FormInterface
    {
        $existingAddress = $this->addressManager->getAddress($user);
        $addressDto = AddressDTO::createFromEntity($existingAddress);
        return $this->createForm(UserAddressFormType::class, $addressDto);
    }
    
    /**
     * Obtém o usuário logado e redireciona se a sessão estiver expirada.
     */
    private function getUserOrRedirect(): ?User
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if ($user === null) {
            $this->addFlash(Toast::ERROR, 'Sua sessão expirou ou você não está logado.');
        }

        return $user;
    }
}
