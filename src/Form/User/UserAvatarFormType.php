<?php

namespace App\Form\User;

use App\Model\ViewportDefinition;
use App\Service\User\AvatarConfiguration;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class UserAvatarFormType extends AbstractType
{
    public function __construct(
        private readonly AvatarConfiguration $avatarConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
    
        $builder
            ->add('avatar', FileType::class, [
                'label' => false,
                'required' => false,
                // Usamos as propriedades injetadas em vez das constantes
                'attr' => [
                    'accept' => $this->avatarConfig->getFormats(),
                    'class' => 'fileUpload',
                    'hidden' => true,
                    'data-formats' => $this->avatarConfig->getFormats(),
                    'data-formats-text' => $this->avatarConfig->getFormatsText(),
                    'data-max-size' => $this->avatarConfig->getMaxSize(),
                    'data-max-size-text' => $this->avatarConfig->getMaxSizeText(),
                    'data-default-avatar-path' => $this->avatarConfig->getDefaultPath(),
                    'data-view-ports' => json_encode($this->avatarConfig->getViewports('square'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'data-view-port-default' => $this->avatarConfig->getViewPortDefault('square'),
                    '@change' => 'hasFile = $event.target.files.length > 0'
                ],
                // Adicionamos a validação do lado do servidor aqui também!
                'constraints' => [
                    new Assert\Image(
                        maxSize: $this->avatarConfig->getMaxSize(),
                        mimeTypes: explode(', ', $this->avatarConfig->getFormats()),
                        maxSizeMessage: 'A imagem é muito grande. O tamanho máximo é ' . $this->avatarConfig->getMaxSizeText(),
                        mimeTypesMessage: 'Por favor, envie uma imagem válida (PNG, JPG).',
                    )
                ]
            ])
            ->add('delete_avatar', CheckboxType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'hidden' => true,
                    'data-checkbox' => 'delete',
                    'x-ref' => "checkbox"
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null
        ]);
    }
}
