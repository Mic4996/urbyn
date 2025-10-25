<?php

namespace App\Controller\_User;

use App\Action\User\UpdateUserAvatarAction;
use App\DTO\User\UserProfileDTO;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Form\Security\ConfirmActionFormType;
use App\Form\User\UserAvatarFormType;
use App\Form\User\UserDataFormType;
use App\Helper\RedirectHelper;
use App\Service\User\UserProfileUpdater;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/app/me')]
#[IsGranted('ROLE_USER')]
class UserProfileController extends AbstractController
{
    public function __construct(
        private readonly UserProfileUpdater $userProfileUpdater,
        private readonly RedirectHelper $redirectHelper,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe a página do perfil do usuário com todos os formulários.
     */
    #[Route('/profile', name:"app_user.profile", methods:["GET"])]
    public function profile(Request $request): Response
    {
        $user = $this->getUserOrRedirect();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }

        // Salva a URL de redirecionamento, se houver
        $this->redirectHelper->save($request);

        $dto = UserProfileDTO::createFromUser($user);
        $form = $this->createForm(UserDataFormType::class, $dto);
        $avatarForm = $this->createForm(UserAvatarFormType::class);
        $passwordRequestForm = $this->createForm(ConfirmActionFormType::class);
        
        return $this->render("user/profile.html.twig", [
            'form' => $form->createView(),
            'avatarForm' => $avatarForm->createView(),
            'passwordRequestForm' => $passwordRequestForm->createView(),
        ]);
    }

    /**
     * Processa a submissão do formulário de dados do usuário.
     */
    #[Route('/profile/update', name:"app_user.profile_update", methods:["POST"])]
    public function profileUpdate(Request $request): Response
    {
        $user = $this->getUserOrRedirect();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }
        
        $dto = UserProfileDTO::createFromUser($user);
        $form = $this->createForm(UserDataFormType::class, $dto);
        $form->handleRequest($request);

        $sucessUpdate = false;
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->userProfileUpdater->update($user, $dto);
                $this->addFlash(Toast::SUCCESS, 'Dados atualizados com sucesso.');
                $sucessUpdate = true;
            } catch (UserFacingException $e) {
               $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Exception $e) {
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao salvar suas alterações.');
                $this->logger->error('Falha inesperada ao atualizar o perfil do usuário.', [
                    'user_id' => $user->getId(),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            // Obtém o primeiro erro do formulário e exibe como Toast
            $errors = $form->getErrors(true);
            $firstError = $errors->current();
            $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
            
            $this->addFlash(Toast::ERROR, $errorMessage);
            $this->logger->warning('Formulário de perfil inválido.', ['errors' => $errors, 'user_id' => $user->getId()]);
        }

        if ($sucessUpdate && $this->redirectHelper->hasRedirect()) {
            $redirectUrl = $this->redirectHelper->consume();
            if ($redirectUrl !== null) {
                return $this->redirect($redirectUrl);
            }
        }
        
        return $this->redirectToRoute('app_user.profile');
    }

    /**
     * Processa o upload e atualização do avatar do usuário.
     */
    #[Route('/avatar/update', name: 'app_user.avatar_update', methods: ['POST'])]
    public function avatarUpdate(
        Request $request, 
        UpdateUserAvatarAction $action
    ): Response {
        $user = $this->getUserOrRedirect();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }
        
        return $action->build($request);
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
