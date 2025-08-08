<?php

namespace App\Action\User;

use App\Builder\Contracts\PageBuilderInterface;
use App\Core\Storage\User\UserStorageManager;
use App\Entity\User;
use App\Form\User\UserAvatarFormType;
use App\Service\User\AvatarConfiguration;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\File\Exception\ExtensionFileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class UpdateUserAvatarAction implements PageBuilderInterface
{
    public function __construct(
        private AvatarConfiguration $avatarConfig,
        private FormFactoryInterface $formFactory,
        private Security $security,
        private UserStorageManager $storageManager,
        private EntityManagerInterface $em,
        private FlashBagInterface $flashBag,
        private UrlGeneratorInterface $router,
        private LoggerInterface $logger
    ) {
    }

    public function build(Request $request, array $options = []): Response
    {
        $user = $this->getAuthenticatedUser();
        $form = $this->formFactory->create(UserAvatarFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->handleFormSubmission($form, $request, $user);
        }

        return new RedirectResponse($this->router->generate('app_profile_overview'));
    }

    private function getAuthenticatedUser(): User
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            $this->logger->warning('Tentativa de acesso não autorizado ao UpdateUserPictureAction');
            throw new AccessDeniedHttpException('Você precisa estar logado para realizar esta ação.');
        }
        return $user;
    }

    private function handleFormSubmission($form, Request $request, User $user): void
    {
        if ($form->isValid()) {
            try {
                $this->processValidForm($form, $request, $user);
            } catch (\Throwable $e) {
                $this->handleProcessingError($e);
            }
        } else {
            $this->handleFormErrors($form);
        }
    }

    private function processValidForm($form, Request $request, User $user): void
    {
        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $form->get('avatar')->getData();

        if ($uploadedFile instanceof UploadedFile) {
            $this->processFileUpload($uploadedFile, $request, $user);
            $this->flashBag->add(Toast::SUCCESS, 'Foto de perfil atualizada com sucesso!');
        } elseif ($form->get('delete_avatar')->getData()) {
            $this->removeAvatar($user);
            $this->flashBag->add(Toast::SUCCESS, 'Foto de perfil removida com sucesso!');
        }
    }

    private function processFileUpload(UploadedFile $uploadedFile, Request $request, User $user): void
    {
        $this->validateFile($uploadedFile);
        
        $cropData = $this->extractCropData($request);
        $finalFilePath = $this->storageManager->saveCroppedAvatar($uploadedFile, $cropData, $user->getId());
        
        $this->updateUserAvatar($user, $finalFilePath);
    }

    private function validateFile(UploadedFile $file): void
    {
        if (!$this->isAllowedMimeType($file)) {
            $this->logger->error('Tentativa de upload de arquivo não permitido', [
                'mimeType' => $file->getMimeType(),
                'allowedTypes' => $this->avatarConfig->getFormats()
            ]);
            throw new ExtensionFileException('Tipo de arquivo não suportado.');
        }

        if ($file->getSize() > $this->avatarConfig->getMaxSize()) {
            throw new \RuntimeException('O arquivo é muito grande. Tamanho máximo permitido: 5MB.');
        }

        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Erro no upload do arquivo: ' . $file->getErrorMessage());
        }
    }

    private function extractCropData(Request $request): array
    {
        $requiredFields = ['topLeftX', 'topLeftY', 'bottomRightX', 'bottomRightY', 'zoom'];
        $cropData = [];
        
        foreach ($requiredFields as $field) {
            $value = $request->request->get($field);
            if ($value === null) {
                throw new \InvalidArgumentException(sprintf('Campo de recorte ausente: %s', $field));
            }
            $cropData[$field] = $value;
        }

        return $cropData;
    }

    private function updateUserAvatar(User $user, ?string $filePath): void
    {
        $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($user, $filePath) {
            // Remove a foto antiga se existir
            if ($user->getLocalAvatarPath()) {
                $this->storageManager->deleteAvatar($user->getLocalAvatarPath());
            }
            
            $user->setLocalAvatarPath($filePath)
                ->setAvatarUrl(null);
                
            $em->persist($user);
        });
    }

    private function removeAvatar(User $user): void
    {
        if ($user->getLocalAvatarPath()) {
            $this->storageManager->deleteAvatar($user->getLocalAvatarPath());
            $this->updateUserAvatar($user, null);
        }
    }

    private function isAllowedMimeType(UploadedFile $file): bool
    {
        $allowedTypes = is_string($this->avatarConfig->getFormats()) 
            ? explode(', ', $this->avatarConfig->getFormats()) 
            : $this->avatarConfig->getFormats();
            
        return in_array($file->getMimeType(), $allowedTypes, true);
    }

    private function handleFormErrors($form): void
    {
        foreach ($form->getErrors(true) as $error) {
            $this->flashBag->add(Toast::ERROR, $error->getMessage());
            $this->logger->debug('Erro de validação no formulário de imagem', [
                'message' => $error->getMessage(),
                'cause' => $error->getCause()
            ]);
        }
    }

    private function handleProcessingError(\Throwable $e): void
    {
        $this->logger->error('Erro ao processar imagem de usuário', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        
        $userMessage = $e instanceof ExtensionFileException 
            ? 'Tipo de arquivo não suportado.' 
            : 'Ocorreu um erro ao processar sua imagem. Por favor, tente novamente.';
            
        $this->flashBag->add(Toast::ERROR, $userMessage);
    }
}