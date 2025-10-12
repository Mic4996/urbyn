<?php

namespace App\Bundles\PaymentBundle\Form;

use App\Bundles\PaymentBundle\Entity\PixAccount;
use App\Bundles\PaymentBundle\Enum\BankCode;
use App\Bundles\PaymentBundle\Enum\PixKeyType;
use App\Helper\FormIdHelper;
use App\Validator\Constraints\ValidPixKey;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class PixAccountType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $disabled = $options['disabled_form'];

        $builder
            ->add('pixEnabled', CheckboxType::class, [
                'label' => 'Ativar pagamentos via Pix',
                'required' => false,
                'help' => 'Permite que seus clientes paguem via Pix manual durante o checkout.',
                'disabled' => $disabled,
            ])
            ->add('pixKeyType', ChoiceType::class, [
                'label' => 'Tipo da chave Pix',
                'choices' => PixKeyType::cases(),
                'choice_label' => fn(PixKeyType $choice) => $choice->getLabel(),
                'choice_value' => fn(?PixKeyType $choice) => $choice?->name,
                'placeholder' => 'Selecione o tipo de chave',
                'required' => true,
                'disabled' => $disabled,
            ])
            ->add('pixKeyValue', TextType::class, [
                'label' => 'Chave Pix',
                'required' => true,
                'attr' => ['autocomplete' => 'off'],
                'help' => 'Informe a chave Pix (ex: CNPJ, e-mail, ou telefone).',
                'disabled' => $disabled,
                'constraints' => [
                    new Assert\NotBlank(message: 'Por favor, insira a chave Pix.'),
                    new Assert\Length(max: 255, maxMessage: 'A chave Pix não pode exceder {{ limit }} caracteres.'),
                    new ValidPixKey(),
                ],
            ])
            ->add('pixAccountHolder', TextType::class, [
                'label' => 'Titular da conta',
                'required' => false,
                'help' => 'Nome completo da pessoa ou razão social da empresa.',
                'disabled' => $disabled,
                'constraints' => [
                    new Assert\NotBlank(message: 'O nome do titular é obrigatório.'),
                    new Assert\Regex(
                        pattern: '/^[A-Za-zÀ-ÖØ-öø-ÿ0-9&.,\'’\-\/\\ ]{2,100}$/u',
                        message: 'O nome do titular deve conter apenas letras, números e caracteres válidos.'
                    ),
                ],
            ])
            ->add('pixBankName', ChoiceType::class, [
                'label' => 'Banco',
                'choices' => array_combine(
                    array_map(fn($case) => $case->label(), BankCode::cases()),
                    BankCode::cases()
                ),
                'choice_label' => fn(BankCode $choice) => $choice->label(),
                'choice_value' => fn(?BankCode $choice) => $choice?->name,
                'placeholder' => 'Selecione o banco',
                'required' => false,
                'disabled' => $disabled,
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['pixAccountHolder']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[A-Za-zÀ-ÖØ-öø-ÿ0-9&.,\'’\-\/\\ ]{2,100}$",
            'message' => 'O nome do titular deve conter apenas letras, números e caracteres válidos.',
            'feedback-id' => FormIdHelper::feedbackId($view['pixAccountHolder']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PixAccount::class,
            'disabled_form' => false,
        ]);

        $resolver->setAllowedTypes('disabled_form', 'bool');
    }
}
