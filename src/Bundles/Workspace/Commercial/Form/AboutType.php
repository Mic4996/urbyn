<?php

namespace App\Bundles\Workspace\Commercial\Form;

use App\Bundles\Workspace\Commercial\Config\CoverConfig;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Blank;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class AboutType extends AbstractType
{
    public function __construct(
        private readonly CoverConfig $coverConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Para a capa, a proporção padrão definida no YAML é 'banner'
        $currentProportion = 'banner';
        $formatsString = implode(', ', $this->coverConfig->getFormats());

        $builder
            ->add('description', TextareaType::class, [
                'required' => true,
                'label' => 'Sobre o Negócio',
                'attr' => [
                    'placeholder' => 'Conte a história do seu negócio, valores e diferenciais...',
                    'rows' => 8,
                    'maxlength' => 500,
                    'class' => 'resize-none'
                ],
                'constraints' => [
                    new NotBlank(
                        message: 'A descrição é obrigatória.'
                    ),
                    new Length(
                        max: 500,
                        maxMessage: 'A descrição não pode ter mais de {{ limit }} caracteres.'
                    ),
                    new Regex(
                        pattern: '/^[^<>{};]+$/u',
                        message: 'A descrição contém caracteres inválidos (como < > { } ;).'
                    ),
                ],
            ])
            ->add('coverFile', FileType::class, [
                'label' => false,
                'mapped' => false, // Processamos via Manager no Controller
                'required' => false,
                'attr' => [
                    'accept' => $formatsString,
                    'class' => 'js-file-upload fileUpload',
                    'hidden' => true,
                    'data-formats' => $formatsString,
                    'data-formats-text' => $this->coverConfig->getFormatsText(),
                    'data-max-size' => $this->coverConfig->getMaxSize(),
                    'data-max-size-text' => $this->coverConfig->getMaxSizeText(),
                    'data-default-path' => $this->coverConfig->getDefaultPath(),
                    'data-view-ports' => json_encode($this->coverConfig->getViewports($currentProportion), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'data-view-port-default' => $this->coverConfig->getViewPortDefault($currentProportion),
                ],
                'constraints' => [
                    new Image(
                        maxSize: $this->coverConfig->getMaxSize(),
                        mimeTypes: $this->coverConfig->getFormats(),
                        maxSizeMessage: 'A imagem de capa é muito grande (Máx: ' . $this->coverConfig->getMaxSizeText() . ').',
                        mimeTypesMessage: 'Formato inválido. Use ' . $this->coverConfig->getFormatsText() . '.',
                    )
                ]
            ])
            ->add('delete_cover', CheckboxType::class, [
                'label' => false,
                'mapped' => false,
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

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['description']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => '^[^<>{};]{0,500}$',
            'message' => 'A descrição deve ter no máximo 500 caracteres e não pode conter < > { } ;',
            'feedback-id' => FormIdHelper::feedbackId($view['description']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CommercialAccount::class,
        ]);
    }
}
