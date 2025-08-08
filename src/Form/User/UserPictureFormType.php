<?php

namespace App\Form\User;

use App\Model\ViewportDefinition;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class UserPictureFormType extends AbstractType
{
    public function __construct(
        private string $pictureFormats,
        private string $pictureFormatsText,
        private int $pictureMaxSize,
        private string $pictureMaxSizeText,
        private array $pictureDimensions,
        private string $pictureDefaultPath
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $viewportDefault = new ViewportDefinition(
            width: $this->pictureDimensions['square']['width'],
            height: $this->pictureDimensions['square']['height'],
            label: '1:1',
            proportionName: 'square',
            isDefault: true,
            svg: '<svg class="h-5 w-5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="4" y="4" width="16" height="16" rx="2" ry="2" /></svg>'
        );
        $viewports = [
            $viewportDefault->toArray(),
        ];

        $builder
            ->add('picture', FileType::class, [
                'label' => false,
                'required' => false,
                // Usamos as propriedades injetadas em vez das constantes
                'attr' => [
                    'accept' => $this->pictureFormats,
                    'class' => 'fileUpload',
                    'hidden' => true,
                    'data-formats' => $this->pictureFormats,
                    'data-formats-text' => $this->pictureFormatsText,
                    'data-max-size' => $this->pictureMaxSize,
                    'data-max-size-text' => $this->pictureMaxSizeText,
                    'data-view-ports' => json_encode($viewports, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'data-view-port-default' => $viewportDefault->toJSON(),
                    'data-default-picture-path' => $this->pictureDefaultPath,
                    '@change' => 'hasFile = $event.target.files.length > 0'
                ],
                // Adicionamos a validação do lado do servidor aqui também!
                'constraints' => [
                    new Assert\Image([
                        'maxSize' => $this->pictureMaxSize,
                        'mimeTypes' => explode(', ', $this->pictureFormats),
                        'maxSizeMessage' => 'A imagem é muito grande. O tamanho máximo é {{ limit }} {{ suffix }}.',
                        'mimeTypesMessage' => 'Por favor, envie uma imagem válida (PNG, JPG).',
                    ])
                ]
            ])
            ->add('delete_picture', CheckboxType::class, [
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
