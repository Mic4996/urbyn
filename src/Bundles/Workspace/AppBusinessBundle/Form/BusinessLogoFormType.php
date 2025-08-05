<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class BusinessLogoFormType extends AbstractType
{
    public function __construct(
        private string $pictureFormats,
        private string $pictureFormatsText,
        private int $pictureMaxSize,
        private string $pictureMaxSizeText,
        private int $pictureMinWidth,
        private int $pictureMinHeight,
        private string $pictureDefaultPath
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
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
                    'data-min-width' => $this->pictureMinWidth,
                    'data-min-height' => $this->pictureMinHeight,
                    'data-default-picture-path' => $this->pictureDefaultPath,
                    '@change' => 'hasFile = $event.target.files.length > 0'
                ],
                // Adicionamos a validação do lado do servidor aqui também!
                'constraints' => [
                    new Assert\Image([
                        'maxSize' => $this->pictureMaxSize,
                        'mimeTypes' => explode(', ', $this->pictureFormats),
                        'minWidth' => $this->pictureMinWidth,
                        'minHeight' => $this->pictureMinHeight,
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
