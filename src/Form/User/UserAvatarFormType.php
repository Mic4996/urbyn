<?php

namespace App\Form\User;

use App\Bundles\Core\Config\UserAvatarConfig;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class UserAvatarFormType extends AbstractType
{
    public function __construct(
        private readonly UserAvatarConfig $imageConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('avatarFile', FileType::class, [
                'label' => false,
                'required' => true,
                'attr' => [
                    'accept' => $this->imageConfig->getFormatsField(),
                    'class' => 'js-file-upload fileUpload',
                    'hidden' => true,
                    'data-formats' => $this->imageConfig->getFormatsField(),
                    'data-formats-text' => $this->imageConfig->getFormatsText(),
                    'data-max-size' => $this->imageConfig->getMaxSize(),
                    'data-max-size-text' => $this->imageConfig->getMaxSizeText(),
                    'data-view-ports' => $this->imageConfig->getViewPortsField('square', single: true),
                    'data-view-port-default' => $this->imageConfig->getViewPortDefault('square'),
                    'data-default-image-path' => $this->imageConfig->getDefaultPath(),
                ],
                'constraints' => [
                    new Assert\Image(
                        maxSize: $this->imageConfig->getMaxSize(),
                        mimeTypes: $this->imageConfig->getFormats(),
                        maxSizeMessage: 'A imagem é muito grande. O tamanho máximo é ' . $this->imageConfig->getMaxSizeText(),
                        mimeTypesMessage: 'Por favor, envie uma imagem válida (' . $this->imageConfig->getFormatsText() . ').',
                    )
                ]
            ])
            ->add('delete_avatar', CheckboxType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'hidden' => true,
                    'class' => 'js-delete-checkbox',
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar',
            ]);
            
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null
        ]);
    }
}
