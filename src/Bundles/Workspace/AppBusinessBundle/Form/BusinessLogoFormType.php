<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Form;

use App\Bundles\Workspace\AppBusinessBundle\Service\LogoConfiguration;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

class BusinessLogoFormType extends AbstractType
{
    public function __construct(
        private readonly LogoConfiguration $logoConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $currentLogoProportion = $options['current_logo_proportion'] ?? 'square';

        $builder
            ->add('logo', FileType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'accept' => $this->logoConfig->getFormats(),
                    'class' => 'js-file-upload fileUpload',
                    'hidden' => true,
                    'data-formats' => $this->logoConfig->getFormats(),
                    'data-formats-text' => $this->logoConfig->getFormatsText(),
                    'data-max-size' => $this->logoConfig->getMaxSize(),
                    'data-max-size-text' => $this->logoConfig->getMaxSizeText(),
                    'data-default-logo-path' => $this->logoConfig->getDefaultPath(),
                    'data-view-ports' => json_encode($this->logoConfig->getViewports($currentLogoProportion), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'data-view-port-default' => $this->logoConfig->getViewPortDefault($currentLogoProportion),
                ],
                'constraints' => [
                    new Image(
                        maxSize: $this->logoConfig->getMaxSize(),
                        mimeTypes: explode(', ', $this->logoConfig->getFormats()),
                        maxSizeMessage: 'A imagem é muito grande. O tamanho máximo é ' . $this->logoConfig->getMaxSizeText(),
                        mimeTypesMessage: 'Por favor, envie uma imagem válida (PNG, JPG).',
                    )
                ]
            ])
            ->add('delete_logo', CheckboxType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'hidden' => true,
                    'class' => 'js-delete-checkbox',
                ],
            ])
            // Botao de submit
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'current_logo_proportion' => 'square'
        ]);
        $resolver->setAllowedTypes('current_logo_proportion', 'string');
    }
}