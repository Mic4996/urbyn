<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Enum\Booking\UnitType;
use App\Bundles\PluginsBundle\File\Booking\Item\ImageConfiguration;
use App\Bundles\PluginsBundle\Validator\Constraints\MaxQuantityForKilogram;
use App\Bundles\PluginsBundle\Validator\Constraints\MaxQuantityForUnit;
use App\Bundles\PluginsBundle\Validator\Constraints\MinQuantityForKilogram;
use App\Bundles\PluginsBundle\Validator\Constraints\MinQuantityForUnit;
use App\Bundles\PluginsBundle\Validator\Constraints\QuantityAvailable;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

class BookableItemType extends AbstractType
{
    public function __construct(
        private readonly ImageConfiguration $imageConfig
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $currentLogoProportion = $options['current_image_proportion'] ?? 'square';
        $extencions = $options['extencions'] ?? [
            'hasColors' => false,
            'hasSizes' => false
        ];
        $data = $options['data'] ?? null;

        $builder
            ->add('image', FileType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'accept' => $this->imageConfig->getFormats(),
                    'class' => 'js-file-upload fileUpload',
                    'hidden' => true,
                    'data-formats' => $this->imageConfig->getFormats(),
                    'data-formats-text' => $this->imageConfig->getFormatsText(),
                    'data-max-size' => $this->imageConfig->getMaxSize(),
                    'data-max-size-text' => $this->imageConfig->getMaxSizeText(),
                    'data-default-image-path' => $this->imageConfig->getDefaultPath(),
                    'data-view-ports' => json_encode($this->imageConfig->getViewports($currentLogoProportion), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'data-view-port-default' => $this->imageConfig->getViewPortDefault($currentLogoProportion),
                ],
                'constraints' => [
                    new Image(
                        maxSize: $this->imageConfig->getMaxSize(),
                        mimeTypes: explode(', ', $this->imageConfig->getFormats()),
                        maxSizeMessage: 'A imagem é muito grande. O tamanho máximo é ' . $this->imageConfig->getMaxSizeText(),
                        mimeTypesMessage: 'Por favor, envie uma imagem válida (PNG, JPG).',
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
                    'maxlength' => 120,
                    'data-pattern' => json_encode([
                        'pattern' => "^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{2,120}$",
                        'message' => 'Nome inválido!',
                        'feedback-id' => 'bookable_item_name_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(message: 'O nome do item é obrigatório.'),
                    new Length(min: 2, max: 120, minMessage: 'O nome deve ter pelo menos {{ limit }} caracteres.', maxMessage: 'O nome não pode ter mais de {{ limit }} caracteres.'),
                    new Regex(pattern: '/^[A-Za-zÀ-ÿ0-9 \-_.()&,\/]{2,120}$/u', message: 'Nome inválido. Use apenas letras, números, espaços e caracteres como: - _ . & , ( ) /'),
                    new Regex(pattern: "/^\S+(?:\s\S+)*$/", message: 'O nome não pode começar ou terminar com espaços em branco.'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Descrição',
                'attr' => [
                    'placeholder' => 'Descreva o item para o cliente. Ex: Reserva de carne fresca para retirada ou entrega.',
                    'rows' => 3,
                    'minlength' => 3,
                    'maxlength' => 200,
                    'data-pattern' => json_encode([
                        'pattern' => "^[A-Za-zÀ-ÿ0-9 \-_.()&,%$\/]{3,200}$",
                        'message' => 'Descrição inválida!',
                        'feedback-id' => 'bookable_item_description_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(message: 'A descrição do item não pode estar em branco.'),
                    new Length(max: 200, maxMessage: 'A descrição não pode ter mais de {{ limit }} caracteres.'),
                    new Regex(pattern: '/^[A-Za-zÀ-ÿ0-9 \-_.()&,%$\/]{3,200}$/u', message: 'Descrição inválida. Use apenas letras, números, espaços e caracteres como: - _ . & , % $ ( ) /'),
                ],
            ])

            ->add('quantityAvailable', HiddenType::class)
            ->add('displayQuantityAvailable', TextType::class, [
                'label' => 'Quantidade Disponível',
                'required' => true,
                'constraints' => [
                    new NotBlank(message: 'A quantidade não pode estar em branco.'),
                    new QuantityAvailable()
                ],
                'data' => $data?->getQuantityAvailable() ?? '0.000',
                'mapped' => false
            ])

            ->add('unitAmount', HiddenType::class)
            ->add('displayUnitAmount', TextType::class, [
                'label' => 'Valor por Unidade (R$)',
                'required' => true,
                'attr' => [
                    'data-amount' => true
                ],
                'constraints' => [
                    new NotBlank(message: 'O valor por unidade não pode estar em branco.'),
                    new GreaterThan(
                        value: -0.01,
                        message: 'O valor por unidade deve ser um número positivo.'
                    ),
                    new Regex(
                        pattern: '/^\d{1,3}(\.\d{3})*,\d{2}$/',
                        message: 'Insira um valor no formato correto, ex: 12,00',
                    ),
                ],
                'data' => $data?->getUnitAmount() ?? '0.00',
                'mapped' => false
            ])
            ->add('unitType', ChoiceType::class, [
                'label' => 'Tipo de Unidade',
                'choices' => UnitType::cases(),
                'choice_label' => fn (UnitType $choice) => $choice->getTranslatedName(),
                'choice_value' => fn (?UnitType $choice) => $choice?->value,
            ])
            ->add('minQuantity', HiddenType::class)
            ->add('displayMinQuantity', TextType::class, [
                'label' => 'Min. Reservavel',
                'required' => true,
                'constraints' => [
                    new MinQuantityForKilogram(
                        min: 0.1
                    ),
                    new MinQuantityForUnit(
                        min: 1
                    ),
                ],
                'data' => $data?->getMinQuantity() ?? '0.000',
                'help' => 'Mínimo que uma pessoa pode reservar.',
                'mapped' => false
            ])
            ->add('maxQuantity', HiddenType::class)
            ->add('displayMaxQuantity', TextType::class, [
                'label' => 'Max. Reservavel',
                'required' => true,
                'constraints' => [
                    new MaxQuantityForKilogram(
                        max: 10000.0
                    ),
                    new MaxQuantityForUnit(
                        max: 10000
                    ),
                ],
                'data' => $data?->getMaxQuantity() ?? '0.000',
                'help' => 'Máximo que uma pessoa pode reservar',
                'mapped' => false
            ])
            ->add('isAvailableForPickup', CheckboxType::class, [
                'label' => 'Disponível para Retirada',
                'required' => false,
            ])
            ->add('deliveryFee', HiddenType::class)
            ->add('displayDeliveryFee', TextType::class, [
                'label' => 'Taxa de Entrega (R$)',
                'required' => false,
                'attr' => [
                    'data-amount' => true,
                    'placeholder' => 'Opcional'
                ],
                'constraints' => [
                    new GreaterThan(
                        value: -0.01,
                        message: 'A taxa de entrega deve ser um número positivo.'
                    ),
                    new Regex(
                        pattern: '/^\d{1,3}(\.\d{3})*,\d{2}$/',
                        message: 'Insira um valor no formato correto, ex: 12,00',
                    ),
                ],
                'data' => $data?->getDeliveryFee() ?? '0.00',
                'mapped' => false
            ])
            ->add('isAvailableForDelivery', CheckboxType::class, [
                'label' => 'Disponível para Entrega',
                'required' => false,
            ])
            ->add('isAvailable', CheckboxType::class, [
                'label' => 'Disponível para Reserva',
                'required' => false,
            ])
            ->add('pickupDeliverySchedule', DateTimeType::class, [
                'label' => 'Horário de Retirada/Entrega',
                'widget' => 'single_text',
                'required' => true,
                'help' => 'Data e hora que o item estará disponível para retirada ou entrega.',
            ])
            // Botao de submit      
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar',
            ]);

            // cores
            if ($extencions['hasColors']) {
                $builder->add('colors', CollectionType::class, [
                    'entry_type' => BookableItemColorType::class,
                    'allow_add' => true,
                    'allow_delete' => true,
                    'by_reference' => false, // importante para OneToMany
                    'label' => 'Cores',
                    'prototype' => true,
                    'attr' => ['class' => 'colors-collection'],
                ]);
            }
            // tamanhos
            if ($extencions['hasSizes']) {
                $builder->add('sizes', CollectionType::class, [
                    'entry_type' => BookableItemSizeType::class,
                    'allow_add' => true,
                    'allow_delete' => true,
                    'by_reference' => false,
                    'label' => 'Tamanhos',
                    'prototype' => true,
                    'attr' => ['class' => 'sizes-collection'],
                ]);
            }

        // Listener para converter o valor do campo exibido antes de submeter
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) {
            $data = $event->getData();
            if (isset($data['displayUnitAmount'])) {
                $data['unitAmount'] = $this->convertToFloat($data['displayUnitAmount']);
                $event->setData($data);
            }

            if (isset($data['displayDeliveryFee'])) {
                $data['deliveryFee'] = $this->convertToFloat($data['displayDeliveryFee']);
                $event->setData($data);
            }

            if (isset($data['displayQuantityAvailable'])) {
                $data['quantityAvailable'] = $this->convertToFloat($data['displayQuantityAvailable']);
                $event->setData($data);
            }

            if (isset($data['displayMinQuantity'])) {
                $data['minQuantity'] = $this->convertToFloat($data['displayMinQuantity']);
                $event->setData($data);
            }

            if (isset($data['displayMaxQuantity'])) {
                $data['maxQuantity'] = $this->convertToFloat($data['displayMaxQuantity']);
                $event->setData($data);
            }
        });  
    }

    private function convertToFloat(string $value): float
    {
        // Remove pontos e substitui vírgula por ponto para conversão
        $value = str_replace(['.', ','], ['', '.'], $value);
        return (float) $value;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BookableItem::class,
            'current_image_proportion' => 'square',
            'extencions' => [
                'hasColors' => false,
                'hasSizes' => false
            ]
        ]);

        $resolver->setAllowedTypes('current_image_proportion', 'string');
        $resolver->setAllowedTypes('extencions', 'array');
    }
}
