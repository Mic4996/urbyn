<?php

namespace App\Form\User;

use App\Bundles\Core\Form\DataTransformer\CpfTransformer;
use App\Entity\UserIdentification;
use App\Helper\FormIdHelper;
use App\Validator\Cpf;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class UserIdentificationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullName', TextType::class, [
                'label' => 'Nome Completo (Conforme Documento)',
                'attr' => [
                    'placeholder' => 'Digite seu nome completo',
                ],
                'disabled' => $options['disabled'],
                'constraints' => [
                    new NotBlank(message: 'O nome completo é obrigatório.'),
                    new Regex(
                        pattern: '/^([A-Za-zÀ-ÿ]+)\s+([A-Za-zÀ-ÿ\s]+)$/u',
                        message: 'Por favor, digite seu nome e sobrenome.'
                    ),
                ],
            ]);
            
            $builder->get('fullName')->addModelTransformer(new CallbackTransformer(
                //  Transform: Do Banco para o Formulário
                function ($nameValue) {
                    if (!$nameValue) return '';

                    // Se o Doctrine devolver um resource (BINARY/BLOB), extraímos a string
                    if (is_resource($nameValue)) {
                        $nameValue = stream_get_contents($nameValue);
                    }

                    return (string) $nameValue;
                },
                // ReverseTransform: Do Formulário para o Banco (Uppercase)
                function ($nameValue) {
                    if (!$nameValue) return null;
                    
                    return mb_strtoupper(trim($nameValue), 'UTF-8');
                }
            ));

            $builder
            ->add('documentCpf', TextType::class, [
                'label' => 'CPF',
                'attr' => [
                    'placeholder' => '000.000.000-00',
                    'data-cpf-mask' => '',
                ],
                'disabled' => $options['disabled'],
                'constraints' => [
                    new NotBlank(message: 'O CPF é obrigatório.'),
                    new Cpf(),
                ],
            ]);

            $builder->get('documentCpf')->addModelTransformer(new CpfTransformer());

            $dateLimit = new \DateTime('-18 years');
            $dateLimit->setTime(0, 0, 0);

            $builder->add('birthDate', DateType::class, [
                'label' => 'Data de Nascimento',
                'widget' => 'single_text',
                'html5' => true,
                'disabled' => $options['disabled'],
                'constraints' => [
                    new NotBlank(message: 'A data de nascimento é obrigatória.')
                ],
            ]);

            $builder->get('birthDate')->addModelTransformer(new CallbackTransformer(
                // Transform: Do Banco para o Formulário (String -> DateTime)
                function ($birthDateValue) {
                    if (!$birthDateValue) return null;

                    // Se vier do banco criptografado (Resource)
                    if (is_resource($birthDateValue)) {
                        $birthDateValue = stream_get_contents($birthDateValue);
                    }
                    
                    // Agora sim pode criar o DateTime
                    return new \DateTime($birthDateValue);
                },
                // ReverseTransform: Do Formulário para o Banco (DateTime -> String)
                function ($birthDateAsObject) {
                    if (!$birthDateAsObject instanceof \DateTimeInterface) {
                        return null;
                    }
                    // Retorna a string formatada para a entidade salvar/criptografar
                    return $birthDateAsObject->format('Y-m-d');
                }
            ));
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Feedback para o Nome
        $view['fullName']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^([A-Za-zÀ-ÿ]+)\s+([A-Za-zÀ-ÿ\s]+)$",
            'message' => 'Digite seu nome completo conforme o documento.',
            'feedback-id' => FormIdHelper::feedbackId($view['fullName']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Feedback para o CPF
        $view['documentCpf']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^(\d{3}\.\d{3}\.\d{3}\-\d{2})|(\d{11})$",
            'message' => 'CPF incompleto ou inválido.',
            'feedback-id' => FormIdHelper::feedbackId($view['documentCpf']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserIdentification::class,
        ]);
    }
}