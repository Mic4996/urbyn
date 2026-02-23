<?php

namespace App\Bundles\Workspace\Commercial\Form;

use App\Bundles\Workspace\Commercial\Config\LogoConfig;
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
        private readonly LogoConfig $logoConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $currentLogoProportion = $options['current_logo_proportion'] ?? 'square';

        // Como getFormats() agora retorna um array, 
        // transformamos em string para os atributos HTML accept e data
        $formatsString = implode(', ', $this->logoConfig->getFormats());

        $builder
            ->add('logo', FileType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'accept' => $formatsString,
                    'class' => 'js-file-upload fileUpload',
                    'hidden' => true,
                    'data-formats' => $formatsString,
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
                        mimeTypes: $this->logoConfig->getFormats(), // Passamos o array direto aqui
                        maxSizeMessage: 'A imagem é muito grande. O tamanho máximo é ' . $this->logoConfig->getMaxSizeText(),
                        mimeTypesMessage: 'Por favor, envie uma imagem válida (' . $this->logoConfig->getFormatsText() . ').',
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