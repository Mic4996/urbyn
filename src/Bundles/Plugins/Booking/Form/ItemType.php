<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Core\Form\DataTransformer\QuantityTransformer;
use App\Bundles\Core\Validator\Constraints\MaxQuantityForKilogram;
use App\Bundles\Core\Validator\Constraints\MaxQuantityForUnit;
use App\Bundles\Core\Validator\Constraints\MinQuantityForKilogram;
use App\Bundles\Core\Validator\Constraints\MinQuantityForUnit;
use App\Bundles\Core\Validator\Constraints\QuantityAvailable;
use App\Bundles\Plugins\Booking\BookingConfig;
use App\Bundles\Plugins\Booking\Config\ItemImageConfig;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\Category;
use App\Bundles\Plugins\Booking\Repository\CategoryRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use App\Enum\UnitType;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

class ItemType extends AbstractType
{
    public function __construct(
        private readonly ItemImageConfig $imageConfig,
        private readonly BookingConfig $bookingConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Booking $bookingSettings */
        $bookingSettings = $options['booking'];

        $isLocked = $options['inShoppingList'];

        // Limites
        $minUnit = $this->bookingConfig->getItemMinQuantityUnit();
        $maxUnit = $this->bookingConfig->getItemMaxQuantityUnit();
        $minKilogram = $this->bookingConfig->getItemMinQuantityKilogram();
        $maxKilogram = $this->bookingConfig->getItemMaxQuantityKilogram();

        $builder
            ->add('image', FileType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'accept' => $this->imageConfig->getFormatsField(),
                    'class' => 'js-file-upload fileUpload',
                    'hidden' => true,
                    'data-formats' => $this->imageConfig->getFormatsField(),
                    'data-formats-text' => $this->imageConfig->getFormatsText(),
                    'data-max-size' => $this->imageConfig->getMaxSize(),
                    'data-max-size-text' => $this->imageConfig->getMaxSizeText(),
                    'data-view-ports' => json_encode($this->imageConfig->getViewports($options['current_image_proportion']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'data-view-port-default' => $this->imageConfig->getViewPortDefault($options['current_image_proportion']),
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
            ->add('delete_image', CheckboxType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'hidden' => true,
                    'class' => 'js-delete-checkbox',
                ],
                'mapped' => false
            ])
            ->add('name', TextType::class, [
                'label' => 'Nome do Item',
                'attr' => [
                    'placeholder' => 'Ex: Carne Bovina (Quilo)',
                    'minlength' => 2,
                    'maxlength' => 120
                ],
                'constraints' => [
                    new NotBlank(message: 'O nome do item é obrigatório.'),
                    new Length(min: 2, max: 120, minMessage: 'O nome deve ter pelo menos {{ limit }} caracteres.', maxMessage: 'O nome não pode ter mais de {{ limit }} caracteres.'),
                    new Regex(pattern: '/^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{2,120}$/u', message: 'Nome inválido. Use apenas letras, números, espaços e caracteres como: - _ . & , ( ) /'),
                    new Regex(pattern: "/^\S+(?:\s\S+)*$/", message: 'O nome não pode começar ou terminar com espaços em branco.'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Descrição (opcional)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Descreva o item para o cliente. Ex: Carne fresca para retirada ou entrega.',
                    'rows' => 3,
                    'minlength' => 3,
                    'maxlength' => 200
                ],
                'constraints' => [
                    new Length(max: 200, maxMessage: 'A descrição não pode ter mais de {{ limit }} caracteres.'),
                    new Regex(pattern: '/^[A-Za-zÀ-ÿ0-9 \-_.()&,%$\/]{3,200}$/u', message: 'Descrição inválida. Use apenas letras, números, espaços e caracteres como: - _ . & , % $ ( ) /'),
                ],
            ])

            ->add('quantityAvailable', TextType::class, [
                'label' => 'Quantidade Disponível',
                'required' => true,
                'attr' => [
                    'data-limit' => json_encode([
                        'unit' => [
                            'min' => $minUnit,
                            'max' => $maxUnit,
                        ],
                        'kilogram' => [
                            'min' => $minKilogram,
                            'max' => $maxKilogram,
                        ]
                    ])
                ],
                'constraints' => [
                    new NotBlank(message: 'A quantidade não pode estar em branco.'),
                    new QuantityAvailable(
                        minGrams: $minKilogram,
                        maxGrams: $maxKilogram,
                        minUnit: $minUnit,
                        maxUnit: $maxUnit,
                    )
                ]
            ])
            ->add('unitAmount', MoneyType::class, [
                'currency' => false,
                'divisor' => 100, // Divide por 100 ao exibir e multiplica ao salvar
                'disabled' => $isLocked,
                'label' => 'Valor por Unidade (R$)',
                'required' => true,
                'attr' => [
                    'data-amount' => true
                ],
                'help' => $isLocked ? 'Tipo bloqueado: existem clientes com este item na lista de compras.' : null,
                'constraints' => [
                    new NotBlank(message: 'O valor não pode estar em branco.'),
                    new GreaterThanOrEqual(
                        value: 0,
                        message: 'O valor deve ser positivo.'
                    ),
                ],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'label' => 'Categoria (opcional)',
                'required' => false,
                'placeholder' => 'Sem categoria',
                'choice_label' => function (Category $category) {
                    // Se tiver pai, mostra "Pai > Filho", senão mostra só o nome
                    return $category->getParent() 
                        ? $category->getParent()->getName() . ' > ' . $category->getName() 
                        : $category->getName();
                },
                'query_builder' => function (CategoryRepository $repo) use ($bookingSettings) {
                    // Filtra categorias apenas deste catálogo
                    return $repo->createQueryBuilder('c')
                        ->where('c.catalog = :catalog')
                        ->setParameter('catalog', $bookingSettings->getCatalog())
                        ->orderBy('c.parent', 'ASC')
                        ->addOrderBy('c.name', 'ASC');
                },
                'help' => 'Organize seus itens em categorias para facilitar a navegação dos clientes.',
            ])
            ->add('unitType', ChoiceType::class, [
                'label' => 'Tipo de Unidade',
                'disabled' => $isLocked,
                'choices' => UnitType::cases(),
                'choice_label' => fn (UnitType $choice) => $choice->getTranslatedName(),
                'choice_value' => fn (?UnitType $choice) => $choice?->value,
                'help' => $isLocked ? 'Preço bloqueado: existem clientes com este item na lista de compras.' : null,
            ])
            ->add('minQuantity', TextType::class, [
                'label' => 'Mín. por pedido',
                'disabled' => $isLocked,
                'required' => true,
                'attr' => [
                    'data-limit' => json_encode([
                        'unit' => [
                            'min' => $minUnit,
                            'max' => $maxUnit,
                        ],
                        'kilogram' => [
                            'min' => $minKilogram,
                            'max' => $maxKilogram,
                        ]
                    ])
                ],
                'constraints' => [
                    new MinQuantityForKilogram(
                        min: $minKilogram,
                        max: $maxKilogram,
                    ),
                    new MinQuantityForUnit(
                        min: $minUnit,
                        max: $maxUnit,
                    ),
                ],
                'help' => $isLocked ? 'Mínimo bloqueado: existem clientes com este item na lista de compras.' : 'Mínimo que uma pessoa pode comprar ou reservar.'
            ])
            ->add('maxQuantity', TextType::class, [
                'label' => 'Máx. por pedido',
                'disabled' => $isLocked,
                'required' => true,
                'attr' => [
                    'data-limit' => json_encode([
                        'unit' => [
                            'min' => $minUnit,
                            'max' => $maxUnit,
                        ],
                        'kilogram' => [
                            'min' => $minKilogram,
                            'max' => $maxKilogram,
                        ]
                    ])
                ],
                'constraints' => [
                    new MaxQuantityForKilogram(
                        max: $maxKilogram,
                        min: $minKilogram 
                    ), 
                    new MaxQuantityForUnit(
                        max: $maxUnit,
                        min: $minUnit,
                    ),
                ],
                'help' => $isLocked ? 'Máximo bloqueado: existem clientes com este item na lista de compras.' : 'Máximo que uma pessoa pode comprar ou reservar.'
            ])
            ->add('isAvailable', CheckboxType::class, [
                'label' => 'Disponível',
                'required' => false,
                'help' => 'Desmarque para ocultar este item do catálogo sem excluí-lo.',
            ])    
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar',
            ]);

            // cores
            if ($bookingSettings->hasColors()) {
                $builder->add('colors', CollectionType::class, [
                    'entry_type' => ItemColorType::class,
                    'allow_add' => true,
                    'allow_delete' => true,
                    'by_reference' => false, // importante para OneToMany
                    'label' => 'Cores',
                    'prototype' => true,
                    'attr' => ['class' => 'colors-collection'],
                    'disabled' => $isLocked,
                    'constraints' => [
                        new Count([
                            'max' => $this->bookingConfig->getItemMaxColors(),
                            'maxMessage' => 'Você atingiu o limite de {{ limit }} cores para este item.',
                        ])
                    ],
                    'help' => $isLocked ? 'Cores bloqueadas: existem clientes com este item na lista de compras.' : null,
                ]);
            }
            // tamanhos
            if ($bookingSettings->hasSizes()) {
                $builder->add('sizes', CollectionType::class, [
                    'entry_type' => ItemSizeType::class,
                    'allow_add' => true,
                    'allow_delete' => true,
                    'by_reference' => false,
                    'label' => 'Tamanhos',
                    'prototype' => true,
                    'attr' => ['class' => 'sizes-collection'],
                    'disabled' => $isLocked,
                    'constraints' => [
                        new Count([
                            'max' => $this->bookingConfig->getItemMaxSizes(),
                            'maxMessage' => 'Você atingiu o limite de {{ limit }} tamanhos para este item.',
                        ])
                    ],
                    'help' => $isLocked ? 'Tamanhos bloqueados: existem clientes com este item na lista de compras.' : null,
                ]);
            }

        $transformer = new QuantityTransformer();
        $builder->get('quantityAvailable')->addModelTransformer($transformer);
        $builder->get('minQuantity')->addModelTransformer($transformer);
        $builder->get('maxQuantity')->addModelTransformer($transformer);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Centraliza a lógica de feedback
        $view['name']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{2,120}$",
            'message' => 'Nome inválido!',
            'feedback-id' => FormIdHelper::feedbackId($view['name']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $view['description']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[A-Za-zÀ-ÿ0-9 \-_.()&,%$\/]{3,200}$",
            'message' => 'Descrição inválida!',
            'feedback-id' => FormIdHelper::feedbackId($view['description']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Item::class,
            'current_image_proportion' => 'square',
            'booking' => null,
            'inShoppingList' => false,
        ]);

        $resolver->setRequired('booking');
        $resolver->setAllowedTypes('booking', [Booking::class]);
    }
}
