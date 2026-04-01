<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Plugins\Booking\Config\CategoryMediaConfig;
use App\Bundles\Plugins\Booking\Entity\Category;
use App\Bundles\Plugins\Booking\Repository\CategoryRepository;
use App\Helper\FormIdHelper;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class CategoryType extends AbstractType
{
    public function __construct(
        private readonly CategoryMediaConfig $imageConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $catalog = $options['catalog'];
        $isSub = $options['is_sub'];
        $currentCategory = $builder->getData();

        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome da Categoria',
                'attr' => [
                    'placeholder' => 'Ex: Bebidas, Roupas Masculinas...',
                    'maxlength' => 50
                ],
                'constraints' => [
                    new NotBlank(message: 'O nome da categoria é obrigatório.'),
                    new Length(max: 50, maxMessage: 'O nome não pode ter mais de {{ limit }} caracteres.'),
                    // Regex PHP: Adicionada a vírgula (,) após o hífen e espaços
                    new Regex([
                        'pattern' => '/^[a-zA-Z0-9À-ÿ\s\-,]+$/u',
                        'message' => 'O nome contém caracteres inválidos (use apenas letras, números, espaços e vírgulas).'
                    ]),
                ],
            ])
            ->add('parent', EntityType::class, [
                'class' => Category::class,
                'disabled' => !$isSub, // Se for sub, não pode mudar o pai aqui para não quebrar a lógica de ícones
                'placeholder' => $isSub ? null : '-- Esta é uma Categoria Principal --',
                'label' => 'Categoria Pai (Opcional)',
                'required' => false,
                'choice_label' => 'name',
                'query_builder' => function (CategoryRepository $repo) use ($catalog, $currentCategory, $isSub) {
                    // Se for subcategoria, nao retornar nada
                    if (!$isSub) {
                        return $repo->createQueryBuilder('c')
                                    ->where('1 = 0'); // Retorna vazio
                    }
                    
                    $qb = $repo->createQueryBuilder('c')
                        ->where('c.catalog = :catalog')
                        ->andWhere('c.parent IS NULL') // Apenas categorias "Root" podem ser pais
                        ->setParameter('catalog', $catalog)
                        ->orderBy('c.name', 'ASC');

                    // Se estiver editando, não pode ser pai de si mesma
                    if ($currentCategory && $currentCategory->getId()) {
                        $qb->andWhere('c.id != :currentId')
                           ->setParameter('currentId', $currentCategory->getId());
                    }

                    return $qb;
                },
                'help' => 'Selecione um pai para criar uma subcategoria.',
            ])
            ->add('featured', CheckboxType::class, [
                'label' => 'Destacar na Página Inicial',
                'required' => false,
                'attr' => [
                    'class' => 'size-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500'
                ],
                'help' => 'Categorias destacadas aparecem em seções especiais na pagina inicial do catálogo.',
            ])
            ->add('iconFile', FileType::class, [
                'label' => false,
                'required' => false,
                'disabled' => $isSub, // Subcategorias não podem ter ícone próprio, herdam do pai.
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
                    new Image(
                        maxSize: $this->imageConfig->getMaxSize(),
                        mimeTypes: $this->imageConfig->getFormats(),
                        maxSizeMessage: 'A imagem é muito grande. O tamanho máximo é ' . $this->imageConfig->getMaxSizeText(),
                        mimeTypesMessage: 'Por favor, envie uma imagem válida (' . $this->imageConfig->getFormatsText() . ').',
                    )
                    ],
                'mapped' => false
            ])
            ->add('delete_icon', CheckboxType::class, [
                'label' => false,
                'required' => false,
                'disabled' => $isSub, // Subcategorias não podem ter ícone próprio, então não faz sentido mostrar opção de deletar
                'attr' => [
                    'hidden' => true,
                    'class' => 'js-delete-checkbox',
                ],
                'mapped' => false
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Padrão de validação JS para o Nome da Categoria
        $view['name']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[a-zA-Z0-9À-ÿ\s\-,]+$",
            'message' => 'Use apenas letras, números, espaços e vírgulas!',
            'feedback-id' => FormIdHelper::feedbackId($view['name']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Category::class,
            'catalog' => null,
            'is_sub' => false,
        ]);
        $resolver->setRequired(['catalog']);
        $resolver->setAllowedTypes('is_sub', 'bool');
    }
}