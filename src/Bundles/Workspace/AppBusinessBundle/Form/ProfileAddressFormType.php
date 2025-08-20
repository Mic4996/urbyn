<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Form;

use App\Bundles\Workspace\AppBusinessBundle\DTO\AddressDTO;
use App\Service\GeographicService;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProfileAddressFormType extends AbstractType
{
    private ?string $prefix = null;

    public function __construct(
        private GeographicService $geographicService
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // pega do options (passado no controller)
        $this->prefix = $options['form_prefix'];
        $states = $this->geographicService->getChoiceStates();

        $builder
            // Nome do endereço
            ->add('name', TextType::class, [
                'label' => 'Nome do endereço',
                'required' => true,
                'attr' => [
                    'placeholder' => 'Ex: Sede, Filial, Casa...',

                    /* Validação com js no frontend */
                    'minlength' => 3,
                    'maxlength' => 25,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú\s0-9]{3,25}$",
                        'message' => 'Informe um nome de endereço válido com letras e números. O tamanho deve ser entre 3 e 25 caracteres.',
                        'feedback-id' => $this->prefix . '_name_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ])
            ->add('street', TextType::class, [
                'label' => 'Logradouro',
                'required' => true,
                'attr' => [
                    'placeholder' => 'Rua, Avenida, Alameda...',
                    'minlength' => 3,
                    'maxlength' => 100,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú\s0-9.'-]{3,100}$",
                        'message' => 'Informe um logradouro válido.',
                        'feedback-id' => $this->prefix . '_street_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]
            ])
            ->add('number', TextType::class, [
                'label' => 'Número',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: 123, S/N',
                    'minlength' => 1,
                    'maxlength' => 10,
                    'data-pattern' => json_encode([
                        'pattern' => "^[0-9]{1,10}(?:[-\s]?[a-zA-Z0-9]+)?$",
                        'message' => 'Este campo permite dígitos iniciais seguidos opcionalmente por letras, números ou caracteres especiais como 123, 123A, 123-A, 123 A, etc.',
                        'feedback-id' => $this->prefix . '_number_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ])
            ->add('complement', TextType::class, [
                'label' => 'Complemento',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Apto, Bloco, Casa...',
                    'minlength' => 3,
                    'maxlength' => 100,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú0-9\\s.'-]{3,100}$",
                        'message' => 'Use letras, números, espaços, pontos, apóstrofos e hifens (mín. 3, máx. 100 caracteres).',
                        'feedback-id' => $this->prefix . '_complement_feedback',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ])
            ->add('neighborhood', TextType::class, [
                'label' => 'Bairro',
                'required' => true,
                'attr' => [
                    'placeholder' => 'Seu bairro',
                    'minlength' => 2,
                    'maxlength' => 60,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú0-9\\s.'-]{2,60}$",
                        'message' => 'Informe um nome de bairro válido.',
                        'feedback-id' => $this->prefix . '_neighborhood_feedback',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ])
            ->add('postalCode', TextType::class, [
                'label' => 'CEP',
                'required' => true,
                'attr' => [
                    'placeholder' => 'XXXXX-XXX',
                    'data-pattern' => json_encode([
                        'pattern' => "^\d{5}-?\d{3}$",
                        'message' => 'O formato do CEP deve ser XXXXX-XXX.',
                        'feedback-id' => $this->prefix . '_postalCode_feedback',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ])
            ->add('state', ChoiceType::class, [
                'label' => 'Estado',
                'placeholder' => 'Escolha o estado...',
                'required' => true,
                'choices' => $states
            ])
            ->add('city', ChoiceType::class, [
                'label' => 'Cidade',
                'placeholder' => 'Escolha a cidade...',
                'required' => true,
            ])
             ->add('coordsLat', TextType::class, [
                'required' => true,
                'attr' => [
                    'hidden' => true,
                ]
            ])
            ->add('coordsLng', TextType::class, [
                'required' => true,
                'attr' => [
                    'hidden' => true,
                ]
            ])
            ->add('isMainAddress', CheckboxType::class, [
                'label' => 'Definir como endereço principal',
                'required' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Alterações',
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
            'data_class' => AddressDTO::class,
            'form_prefix' => 'address_form',
        ]);
    }

}
