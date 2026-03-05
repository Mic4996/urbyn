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
        private readonly UserAvatarConfig $avatarConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $formatsString = implode(', ', $this->avatarConfig->getFormats());
        $builder
            ->add('avatarFile', FileType::class, [
                'label' => false,
                'required' => true,
                'attr' => [
                    'accept' => $formatsString,
                    'class' => 'js-file-upload fileUpload',
                    'hidden' => true,
                    'data-formats' => $formatsString,
                    'data-formats-text' => $this->avatarConfig->getFormatsText(),
                    'data-max-size' => $this->avatarConfig->getMaxSize(),
                    'data-max-size-text' => $this->avatarConfig->getMaxSizeText(),
                    'data-default-avatar-path' => $this->avatarConfig->getDefaultPath(),
                    'data-view-ports' => json_encode($this->avatarConfig->getViewports('square'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'data-view-port-default' => $this->avatarConfig->getViewPortDefault('square'),
                ],
                'constraints' => [
                    new Assert\Image(
                        maxSize: $this->avatarConfig->getMaxSize(),
                        mimeTypes: $this->avatarConfig->getFormats(),
                        maxSizeMessage: 'A imagem é muito grande. O tamanho máximo é ' . $this->avatarConfig->getMaxSizeText(),
                        mimeTypesMessage: 'Por favor, envie uma imagem válida (' . $this->avatarConfig->getFormatsText() . ').',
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
