<?php

namespace App\Form\User;

use App\DTO\User\AddressDTO;
use App\Service\GeographicService;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserAddressFormType extends AbstractType
{
    public function __construct(
        private GeographicService $geographicService
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $states = $this->geographicService->getChoiceStates();

        // Estilos padrão para os campos do formulário
        $defaultInputClass = 'relative block w-full appearance-none rounded-md border border-gray-300 px-3 py-2 text-gray-900 disabled:opacity-50 placeholder-gray-500 focus:z-10 focus:border-indigo-500 focus:outline-none focus:ring-indigo-500 sm:text-sm';
        $defaultLabelClass = 'block text-sm font-medium leading-6 text-gray-900 dark:text-white';

        $builder
            ->add('street', TextType::class, [
                'label' => 'Logradouro',
                'required' => true,
                'label_attr' => ['class' => $defaultLabelClass],
                'attr' => [
                    'x-ref' => 'street',
                    'class' => $defaultInputClass,
                    'placeholder' => 'Rua, Avenida, Alameda...',
                    'minlength' => 3,
                    'maxlength' => 100,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú\s0-9.'-]{3,100}$",
                        'message' => 'Informe um logradouro válido.',
                        'feedback-id' => 'user_address_form_street_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]
            ])
            ->add('number', TextType::class, [
                'label' => 'Número',
                'required' => false,
                'label_attr' => ['class' => $defaultLabelClass],
                'attr' => [
                    'x-ref' => 'number',
                    'class' => $defaultInputClass,
                    'placeholder' => 'Ex: 123, S/N',
                    'minlength' => 1,
                    'maxlength' => 10,
                    'data-pattern' => json_encode([
                        'pattern' => "^[0-9]{1,10}(?:[-\s]?[a-zA-Z0-9]+)?$",
                        'pattern_info' => 'Este campo permite dígitos iniciais seguidos opcionalmente por letras, números ou caracteres especiais como 123, 123A, 123-A, 123 A, etc.',
                        'feedback-id' => 'user_address_form_number_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ])
            ->add('complement', TextType::class, [
                'label' => 'Complemento',
                'required' => false,
                'label_attr' => ['class' => $defaultLabelClass],
                'attr' => [
                    'x-ref' => 'complement',
                    'class' => $defaultInputClass,
                    'placeholder' => 'Apto, Bloco, Casa...',
                    'minlength' => 3,
                    'maxlength' => 100,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú0-9\\s.'-]{3,100}$",
                        'pattern_info' => 'Use letras, números, espaços, pontos, apóstrofos e hifens (mín. 3, máx. 100 caracteres).',
                        'feedback-id' => 'user_address_form_complement_feedback',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ])
            ->add('neighborhood', TextType::class, [
                'label' => 'Bairro',
                'label_attr' => ['class' => $defaultLabelClass],
                'attr' => [
                    'x-ref' => 'neighborhood',
                    'class' => $defaultInputClass,
                    'placeholder' => 'Seu bairro',
                    'minlength' => 2,
                    'maxlength' => 60,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú0-9\\s.'-]{2,60}$",
                        'message' => 'Informe um nome de bairro válido.',
                        'feedback-id' => 'user_address_form_neighborhood_feedback',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ])
            ->add('postalCode', TextType::class, [
                'label' => 'CEP',
                'label_attr' => ['class' => $defaultLabelClass],
                'attr' => [
                    'class' => $defaultInputClass,
                    'x-ref' => 'postalCode',
                    'placeholder' => 'XXXXX-XXX',
                    'data-pattern' => json_encode([
                        'pattern' => "^\d{5}-?\d{3}$",
                        'message' => 'O formato do CEP deve ser XXXXX-XXX.',
                        'feedback-id' => 'user_address_form_postalCode_feedback',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ])
            ->add('state', ChoiceType::class, [
                'label' => 'Estado',
                'placeholder' => 'Escolha o estado...',
                'choices' => $states,
                'attr' => [
                    'class' => $defaultInputClass,
                ],
            ])
            ->add('city', ChoiceType::class, [
                'label' => 'Cidade',
                'label_attr' => ['class' => $defaultLabelClass],
                'placeholder' => 'Escolha a cidade...',
                'required' => true,
                'attr' => [
                    'class' => $defaultInputClass,
                ],
            ])
             ->add('coordsLat', TextType::class, [
                'required' => true,
                'attr' => [
                    'hidden' => true,
                    'x-ref' => "lat",
                    ':value' => "coords.lat"
                ]
            ])
            ->add('coordsLng', TextType::class, [
                'required' => true,
                'attr' => [
                    'hidden' => true,
                    'x-ref' => "lng",
                    ':value' => "coords.lng"
                ]
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Alterações',
                'attr' => [
                    'class' => 'rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold disabled:opacity-50 text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 cursor-pointer'
                ]
            ]);

            $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) {
                $data = $event->getData();
                $form = $event->getForm();

                if ($data && $data->state) {
                    $cities = $this->geographicService->getChoiceCitiesByState($data->state);
                    $form->add('city', ChoiceType::class, [
                        'choices' => $cities,
                    ]);
                }
            });

            $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) {
                $data = $event->getData();
                $form = $event->getForm();

                if (!empty($data['state'])) {
                    $cities = $this->geographicService->getChoiceCitiesByState($data['state']);
                    $form->add('city', ChoiceType::class, [
                        'choices' => $cities,
                    ]);
                }
            });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Para maior flexibilidade, o ideal é usar um DTO
            'data_class' => AddressDTO::class, 
        ]);
    }
}