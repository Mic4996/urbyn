<?php

namespace App\Controller\_User;

use App\Bundles\Core\Controller\Platform\Traits\MediaHandlerTrait;
use App\Bundles\Core\Dto\Platform\Messaging\WhatsAppVerificationDto;
use App\Bundles\Core\Enum\Platform\Messaging\WhatsAppStatus;
use App\Bundles\Core\File\UserAvatarManager;
use App\Bundles\Core\Form\Platform\PhoneFormType;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\DTO\User\UserProfileDTO;
use App\Entity\User;
use App\Entity\UserIdentification;
use App\Enum\UserIdentificationStatus;
use App\Exception\UserFacingException;
use App\Form\Security\ConfirmActionFormType;
use App\Form\User\UserAvatarFormType;
use App\Form\User\UserDataFormType;
use App\Form\User\UserIdentificationType;
use App\Helper\RedirectHelper;
use App\Service\User\UserProfileUpdater;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/me')]
#[IsGranted('ROLE_USER')]
class UserProfileController extends AbstractController
{
    use MediaHandlerTrait;
    use HttpResponderTrait;

    public function __construct(
        private readonly UserProfileUpdater $userProfileUpdater,
        private readonly RedirectHelper $redirectHelper,
        private readonly NotificationService $notificationService,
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
        $avatarForm = $this->createForm(UserAvatarFormType::class, null, [
            'action' => $this->generateUrl('app_user.avatar_update'),
            'method' => 'POST',
            'attr' => [
                'data-turbo' => 'false', // Desativa o Turbo para este formulário específico
            ]
        ]);
        $passwordRequestForm = $this->createForm(ConfirmActionFormType::class, null, [
            'action' => $this->generateUrl('user.forgot_password_request')
        ]);

        $status = $user->getPhoneStatus();
        $action = ($status === WhatsAppStatus::CODE_SENT) 
            ? $this->generateUrl('app_user.phone_validation.verify_code')
            : $this->generateUrl('app_user.phone_validation.send_code');

        $whatsAppDto = new WhatsAppVerificationDto();
        $whatsAppDto->setPhone($user->getPhone());
        $phoneForm = $this->createForm(PhoneFormType::class, $whatsAppDto, [
            'status' => $status,
            'action' => $action
        ]);

        $identification = $user->getIdentification() ?? new UserIdentification();
        $status = $identification->getStatus();

        // O form só fica editável se for novo (null), ou se foi REJEITADO
        $isEditable = ($status === null || $status->isRejected());

        $identificationForm = $this->createForm(UserIdentificationType::class, $identification, [
            'action' => $this->generateUrl('app_user.profile_identification_update'),
            'disabled' => !$isEditable,
        ]);
        
        return $this->render("user/profile.html.twig", [
            'form' => $form->createView(),
            'avatarForm' => $avatarForm->createView(),
            'passwordRequestForm' => $passwordRequestForm->createView(),
            'phoneForm' => $phoneForm->createView(),
            'identification' => $identification,
            'identificationForm' => $identificationForm->createView(),
        ]);
    }

    #[Route('/profile/identification/update', name: "app_user.profile_identification_update", methods: ["POST"])]
    public function identificationUpdate(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUserOrRedirect();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }

        $identification = $user->getIdentification() ?? (new UserIdentification())->setUser($user);

        // Se já existe um status e ele NÃO permite edição (ex: Pendente ou Verificado)
        if ($identification->getStatus() !== null && !$identification->getStatus()->canEdit()) {
            if ($identification->getStatus()->isVerified()) {
                $this->addFlash(Toast::INFO, 'Seus dados já estão verificados.');
            } else {
                $this->addFlash(Toast::WARNING, 'Seus dados estão em análise e não podem ser alterados.');
            }
            return $this->redirectToRoute('app_user.profile');
        }

        $form = $this->createForm(UserIdentificationType::class, $identification);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Capturamos se é o primeiro envio antes de persistir
                $isFirstAttempt = $identification->getFailedAttempts() === 0;

                $identification->setStatus(UserIdentificationStatus::PENDING);
                $em->persist($identification);
                $em->flush();

                // --- LÓGICA DE NOTIFICAÇÃO ---
                if ($isFirstAttempt) {
                    $this->notificationService->notifyUser(
                        $user->getId(),
                        'Identificação em Análise',
                        'Recebemos seus documentos. Nossa equipe revisará os dados em breve. <strong>Pagamentos online já estão liberados para você!</strong>',
                    );
                } else {
                    $this->notificationService->notifyUser(
                        $user->getId(),
                        'Reanálise de Identidade',
                        'Seus novos dados foram enviados. Por segurança, <strong>as transações online estão suspensas</strong> até que a validação seja concluída.',
                    );
                }

                $this->addFlash(Toast::SUCCESS, 'Documentos de identificação atualizados.');
                
                if ($this->redirectHelper->hasRedirect()) {
                    return $this->redirect($this->redirectHelper->consume());
                }
            } catch (\Exception $e) {
                $this->logger->error('Erro ao atualizar identificação do usuário', [
                    'user_id' => $user->getId(),
                    'error' => $e->getMessage()
                ]);
                $this->addFlash(Toast::ERROR, 'Erro ao salvar os dados de identificação.');
            }
        } else {
            $this->addFlash(Toast::ERROR, $this->getFirstFormError($form) ?? 'Verifique os dados do documento informados.');
        }

        return $this->redirectToRoute('app_user.profile');
    }

/*     #[Route('/profile/identification/update', name: "app_user.profile_identification_update", methods: ["POST"])]
    public function identificationUpdate(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUserOrRedirect();
        if ($user === null) {
            return $this->redirectToRoute('app_login');
        }

        $identification = $user->getIdentification() ?? (new UserIdentification())->setUser($user);

        // Se já existe um status e ele NÃO permite edição (ex: Pendente ou Verificado)
        if ($identification->getStatus() !== null && !$identification->getStatus()->canEdit()) {
            if ($identification->getStatus()->isVerified()) {
                $this->addFlash(Toast::INFO, 'Seus dados já estão verificados.');
            } else {
                $this->addFlash(Toast::WARNING, 'Seus dados estão em análise e não podem ser alterados.');
            }
            return $this->redirectToRoute('app_user.profile');
        }

        $form = $this->createForm(UserIdentificationType::class, $identification);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {

                $identification->setStatus(UserIdentificationStatus::PENDING);
                $em->persist($identification);
                $em->flush();

                $this->addFlash(Toast::SUCCESS, 'Documentos de identificação atualizados.');
                
                if ($this->redirectHelper->hasRedirect()) {
                    return $this->redirect($this->redirectHelper->consume());
                }
            } catch (\Exception $e) {
                $this->logger->error('Erro ao atualizar identificação do usuário', [
                    'user_id' => $user->getId(),
                    'error' => $e->getMessage()
                ]);
                $this->addFlash(Toast::ERROR, 'Erro ao salvar os dados de identificação.');
            }
        } else {
            $this->addFlash(Toast::ERROR, $this->getFirstFormError($form) ?? 'Verifique os dados do documento informados.');
        }

        return $this->redirectToRoute('app_user.profile');
    }
     */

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
        UserAvatarManager $avatarManager,
        EntityManagerInterface $em
    ): Response {

        $form = $this->createForm(UserAvatarFormType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {

                    /** @var User $user */
                    $user = $this->getUser();

                    // Gerenciar Imagem
                    $file = $form->get('avatarFile')->getData();
                    $shouldDelete = $form->get('delete_avatar')->getData();

                    if ($file) {
                        // Se enviou uma nova, deletamos a antiga fisicamente antes
                        if ($user->getLocalAvatarPath()) {
                            $avatarManager->deleteFile($user->getLocalAvatarPath());
                        }

                        $cropData = $this->extractCropData($request);
                        $path = $avatarManager->saveAvatar($file, $cropData);
                        $user->setLocalAvatarPath($path);
                    } elseif ($shouldDelete) {
                        $avatarManager->deleteFile($user->getLocalAvatarPath());
                        $user->setLocalAvatarPath(null);
                    }

                    $em->flush();
                    
                    $this->addFlash(Toast::SUCCESS, 'Perfil atualizado com sucesso!');
                    return $this->redirectToRoute('app_user.profile');

                } catch (\Exception $e) {
                    $this->logger->error("Erro no processamento da imagem de avatar: " . $e->getMessage());
                    $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao modificar a imagem de avatar.');
                }
            }else{
                $this->addFlash(Toast::ERROR, $this->getFirstFormError($form) ?? 'Verifique os dados informados.');
            }
        }

        return $this->redirectToRoute('app_user.profile');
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
