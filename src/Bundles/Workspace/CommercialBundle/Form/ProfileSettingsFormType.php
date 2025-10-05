<?php

namespace App\Bundles\Workspace\CommercialBundle\Form;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialSettings;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

class ProfileSettingsFormType extends AbstractType
{
    // Padrões regex para validação
    private const ABSENCE_MESSAGE_REGEX_PATTERN = "^[a-zA-ZÀ-ÿ0-9\s.,!?&'\"()\-\+]{10,255}$";

    public function __construct(
        private readonly RouterInterface $router
    ){}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var CommercialAccount $commercialAccount */
        $commercialAccount = $options['commercial_account'];

        if ($this->shouldShowField($options, 'isActive')) {
            // Gerar url para a pagina da mensagem de ausência
            $absenceMessageUrl = $this->router->generate('commercial_manager.settings.absence_message', [
                'workspace_profile_id' => $commercialAccount->getId()
            ]);
            $builder->add('isActive', CheckboxType::class, [
                    'label' => 'Exibir perfil publicamente',
                    'disabled' => $options['disabled_form'],
                    'required' => false,
                    'help' => 'Se desativado, os aplicativos, informações de contato, endereço e horários não serão exibidos publicamente. Você poderá configurar uma mensagem personalizada para os visitantes. <a href="' . $absenceMessageUrl . '" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-200">Saiba mais</a>',
                    ]);
            }

            if ($this->shouldShowField($options, 'absenceMessage')) {
                $builder->add('absenceMessage', TextareaType::class, [
                    'label' => false,
                    'required' => false,
                    'disabled' => $options['disabled_form'],
                    'attr' => [
                        'placeholder' => 'Digite uma mensagem de ausência',
                        'rows' => 5,
                        'minlength' => 10,
                        'maxlength' => 255,
                        'data-pattern' => json_encode([
                            'pattern' => self::ABSENCE_MESSAGE_REGEX_PATTERN,
                            'message' => 'A mensagem de ausência deve ter entre 10 e 255 caracteres e pode conter letras, números, espaços e os seguintes símbolos: . , ! ? & \' " ( ) - +',
                            'feedback-id' => 'profile_settings_form_absenceMessage_feedback'
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ],
                    'constraints' => [
                        new Length(
                            min: 10,
                            minMessage: 'A mensagem de ausência deve ter pelo menos {{ limit }} caracteres.',
                            max: 255,
                            maxMessage: 'A mensagem de ausência não pode ter mais de {{ limit }} caracteres.',
                        ),
                        new Regex(
                            pattern: "/" . self::ABSENCE_MESSAGE_REGEX_PATTERN . "/u",
                            message: 'A mensagem de ausência pode conter apenas letras, números, espaços e os seguintes símbolos: . , ! ? & \' " ( ) - +',
                        ),
                    ],
                ]);
            }

            $builder->add('submit', SubmitType::class, [
                'label' => 'Salvar',
                'disabled' => $options['disabled_form']
            ]);
    }

    /**
     * Verifica se um campo deve ser exibido.
     * 
     * @param array $options Opções do formulário.
     * @param string $fieldName Nome do campo.
     * @return bool
     */
    private function shouldShowField(
        array $options, string $fieldName
        ): bool {
        return $options['visible_fields'] === null || in_array($fieldName, $options['visible_fields'], true);
    }
    
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CommercialSettings::class,
            'commercial_account' => null,
            'visible_fields' => null, // null = mostrar tudo
            'disabled_form' => false,
        ]);

        // Campos requeridos
        $resolver->setRequired('commercial_account');
        $resolver->setRequired('visible_fields');

        // Tipos permitidos
        $resolver->setAllowedTypes('commercial_account', [CommercialAccount::class, 'null']);
        $resolver->setAllowedTypes('visible_fields', ['array', 'null']);
        $resolver->setAllowedTypes('disabled_form', ['bool']);
    }
}
