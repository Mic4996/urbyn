<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Enum\LogoType;
use App\Bundles\Workspace\AppBusinessBundle\File\Logo\LogoManager;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessLogoFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\LogoConfiguration;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\File\Exception\ExtensionFileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Form\FormInterface;

final class LogoUpdaterAction implements PageBuilderInterface
{
    public function __construct(
        private LogoConfiguration $logoConfig,
        private LogoManager $logoManager,
        private FormFactoryInterface $formFactory,
        private EntityManagerInterface $em,
        private FlashBagInterface $flashBag,
        private UrlGeneratorInterface $router,
        private LoggerInterface $logger
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        /** @var CommercialAccount $commercialAccount */
        $commercialAccount = $options['commercial_account'];
        $form = $this->formFactory->create(BusinessLogoFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->handleFormSubmission($form, $request, $commercialAccount);
        }

        return new RedirectResponse($this->router->generate('business_manager.profile.index', [
            'business_id' => $commercialAccount->getId()
        ]));
    }

    private function handleFormSubmission(FormInterface $form, Request $request, CommercialAccount $commercialAccount): void
    {
        if ($form->isValid()) {
            try {
                $this->processValidForm($form, $request, $commercialAccount);
            } catch (\Throwable $e) {
                $this->handleProcessingError($e);
            }
        } else {
            $this->handleFormErrors($form);
        }
    }

    private function processValidForm(FormInterface $form, Request $request, CommercialAccount $commercialAccount): void
    {
        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $form->get('logo')->getData();

        if ($uploadedFile instanceof UploadedFile) {
            $this->processFileUpload($uploadedFile, $request, $commercialAccount);
            $this->flashBag->add(Toast::SUCCESS, 'Logo atualizada com sucesso!');
        } elseif ($form->get('delete_logo')->getData()) {
            $this->removeLogo($commercialAccount);
            $this->flashBag->add(Toast::SUCCESS, 'Logo removida com sucesso!');
        }
    }

    private function processFileUpload(UploadedFile $uploadedFile, Request $request, CommercialAccount $commercialAccount): void
    {
        $this->validateFile($uploadedFile);

        $cropData = $this->extractCropData($request);
        $finalFilePath = $this->logoManager->saveCroppedLogo($uploadedFile, $cropData);

        // Obter o tipo de proporção da imagem
        $imageProporcionType = $this->logoManager->getImageProportionType($cropData['width'], $cropData['height']);
        $this->updateLogo($commercialAccount, $finalFilePath, $imageProporcionType);
    }

    private function validateFile(UploadedFile $file): void
    {
        if (!$this->isAllowedMimeType($file)) {
            $this->logger->error('Tentativa de upload de arquivo não permitido', [
                'mimeType' => $file->getMimeType(),
                'allowedTypes' => $this->logoConfig->getFormats()
            ]);
            throw new ExtensionFileException('Tipo de arquivo não suportado.');
        }

        if ($file->getSize() > $this->logoConfig->getMaxSize()) {
            throw new \RuntimeException('O arquivo é muito grande. Tamanho máximo permitido: ' . $this->logoConfig->getMaxSizeText());
        }

        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Erro no upload do arquivo: ' . $file->getErrorMessage());
        }
    }

    private function extractCropData(Request $request): array
    {
        $requiredFields = ['topLeftX', 'topLeftY', 'bottomRightX', 'bottomRightY', 'zoom', 'width', 'height'];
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

    private function updateLogo(CommercialAccount $commercialAccount, ?string $filePath, ?LogoType $imageProporcionType = null): void
    {
        $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($commercialAccount, $filePath, $imageProporcionType) {
            if ($commercialAccount->getLogoPath()) {
                $this->logoManager->deleteLogo($commercialAccount->getLogoPath());
            }
            $commercialAccount->setLogoPath($filePath);
            if ($imageProporcionType) {
                $commercialAccount->setLogoType($imageProporcionType);
            }

            $em->persist($commercialAccount);
        });
    }

    private function removeLogo(CommercialAccount $commercialAccount): void
    {
        $this->updateLogo($commercialAccount, null);
    }

    private function isAllowedMimeType(UploadedFile $file): bool
    {
        $allowedTypes = is_string($this->logoConfig->getFormats()) 
            ? array_map('trim', explode(',', $this->logoConfig->getFormats()))
            : $this->logoConfig->getFormats();

        return in_array($file->getMimeType(), $allowedTypes, true);
    }

    private function handleFormErrors(FormInterface $form): void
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
        $this->logger->error('Erro ao processar imagem logo', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        $userMessage = $e instanceof ExtensionFileException 
            ? 'Tipo de arquivo não suportado.' 
            : 'Ocorreu um erro ao processar sua imagem. Por favor, tente novamente.';

        $this->flashBag->add(Toast::ERROR, $userMessage);
    }
}
