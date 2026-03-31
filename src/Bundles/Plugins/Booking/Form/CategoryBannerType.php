<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Plugins\Booking\Config\CategoryMediaConfig;
use App\Bundles\Plugins\Booking\Entity\Category;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\Regex;

class CategoryBannerType extends AbstractType
{
    public function __construct(
        private readonly CategoryMediaConfig $imageConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bannerFile', FileType::class, [
                'label' => false,
                'required' => false,
                'mapped' => false,
                'attr' => [
                    'accept' => $this->imageConfig->getFormatsField(),
                    'class' => 'js-file-upload fileUpload',
                    'hidden' => true,
                    'data-formats' => $this->imageConfig->getFormatsField(),
                    'data-formats-text' => $this->imageConfig->getFormatsText(),
                    'data-max-size' => $this->imageConfig->getMaxSize(),
                    'data-max-size-text' => $this->imageConfig->getMaxSizeText(),
                    'data-view-ports' => $this->imageConfig->getViewPortsField('banner', single: true),
                    'data-view-port-default' => $this->imageConfig->getViewPortDefault('banner'),
                    'data-default-image-path' => $this->imageConfig->getDefaultPath(),
                ],
                'constraints' => [
                    new Image(
                        maxSize: $this->imageConfig->getMaxSize(),
                        mimeTypes: $this->imageConfig->getFormats(),
                        maxSizeMessage: 'O banner é muito grande (Máx: ' . $this->imageConfig->getMaxSizeText() . ').',
                    )
                ],
            ])
            ->add('delete_banner', CheckboxType::class, [
                'label' => false,
                'required' => false,
                'mapped' => false,
                'attr' => [
                    'hidden' => true,
                    'class' => 'js-delete-checkbox',
                ],
            ])
            ->add('bannerLink', TextType::class, [
                'label' => 'Link do Banner (Opcional)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'https://www.urbyn.com.br/c/seu-link/sua-pagina',
                ],
                'constraints' => [
                    new Regex(
                        // Valida se começa com o domínio Urbyn ou caminhos relativos /
                        pattern: '/^(https?:\/\/([^\/]+\.)?urbyn\.com\.br\/|#|\/).*$/i',
                        message: 'Apenas URLs do ecossistema Urbyn são permitidas.'
                    )
                ],
                'help' => 'Ao clicar no banner, o usuário será redirecionado para este link. Apenas urls de páginas do Urbyn são permitidas.',
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Padrão de validação JS para o Link do Banner
        $view['bannerLink']->vars['attr']['data-pattern'] = json_encode([
            // Regex JS simplificada para o domínio
            'pattern' => "^(https?:\/\/([^\/]+\.)?urbyn\.com\.br\/|#|\/).*$",
            'message' => 'Use um link válido do Urbyn!',
            'feedback-id' => FormIdHelper::feedbackId($view['bannerLink']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Category::class,
        ]);
    }
}