<?php

namespace App\Bundles\PaymentBundle\Form;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\PaymentBundle\Entity\PaymentMethods;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PaymentMethodsType extends AbstractType
{
    public function __construct(private readonly PaymentConfigurationGuard $guard){}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var WorkspaceProfile $profile */
        $profile = $options['profile'];

        /** @var PaymentMethods $data */
        $data = $builder->getData();
        
        // Mapeamos quais gateways estão disponíveis e ativos para cada tipo
        $pixGateways = $this->getAvailableGateways($profile, 'pix');
        $cardGateways = $this->getAvailableGateways($profile, 'card');
        $ticketGateways = $this->getAvailableGateways($profile, 'ticket');

        // Desabilitar campos
        $disabledPix = false; //empty($pixGateways) || $this->guard->isMethodLocked($profile, PaymentMethod::PIX);
        $disabledCard = empty($cardGateways) || $this->guard->isMethodLocked($profile, PaymentMethod::CREDIT_CARD);
        $disabledTicket = empty($ticketGateways) || $this->guard->isMethodLocked($profile, PaymentMethod::TICKET);

        $builder
            // --- PIX ONLINE ---
            ->add('pixOnlineEnabled', CheckboxType::class, [
                'required' => false,
                'label' => false,
                'disabled' => $disabledPix
            ])
            ->add('pixOnlineGateway', EnumType::class, [
                'label' => 'Gateway',
                'required' => false,
                'class' => Gateway::class,
                'choices' => $pixGateways,
                'choice_label' => fn (Gateway $choice) => $choice->getLabel(),
                'placeholder' => 'Selecione o Gateway',
                'disabled' => $disabledPix,
                'invalid_message' => 'Seleção inválida.',
                'error_bubbling' => false, // Garante que o erro fique no campo
            ])

            // --- CARTÃO ONLINE ---
            ->add('cardOnlineEnabled', CheckboxType::class, [
                'required' => false,
                'label' => false,
                'disabled' => $disabledCard
            ])
            ->add('cardOnlineGateway', EnumType::class, [
                'label' => 'Gateway',
                'required' => false,
                'class' => Gateway::class,
                'choices' => $cardGateways,
                'choice_label' => fn (Gateway $choice) => $choice->getLabel(),
                'placeholder' => 'Selecione o Gateway',
                'disabled' => $disabledCard,
                'invalid_message' => 'Seleção inválida.',
                'error_bubbling' => false, // Garante que o erro fique no campo
            ])

            // --- BOLETO ONLINE ---
            ->add('ticketOnlineEnabled', CheckboxType::class, [
                'required' => false,
                'label' => false,
                'disabled' => $disabledTicket
            ])
            ->add('ticketOnlineGateway', EnumType::class, [
                'label' => 'Gateway',
                'required' => false,
                'class' => Gateway::class,
                'choices' => $ticketGateways,
                'choice_label' => fn (Gateway $choice) => $choice->getLabel(),
                'placeholder' => 'Selecione o Gateway',
                'disabled' => $disabledTicket,
                'invalid_message' => 'Seleção inválida.',
                'error_bubbling' => false, // Garante que o erro fique no campo
            ])

            // --- MÉTODOS INTERNOS E PRESENCIAIS ---
            ->add('acceptStoreCredit', CheckboxType::class, [
                'required' => false,
                'label' => 'Crédito da Loja',
                'disabled' => $this->guard->isMethodLocked($profile, PaymentMethod::STORE_CREDIT)
            ])
            ->add('acceptCash', CheckboxType::class, [
                'required' => false,
                'label' => 'Dinheiro',
                'disabled' => $this->guard->isMethodLocked($profile, PaymentMethod::CASH)
            ])
            ->add('acceptCardOnDelivery', CheckboxType::class, [
                'required' => false,
                'label' => 'Maquininha',
                'disabled' => $this->guard->isMethodLocked($profile, PaymentMethod::CARD_POS)
            ])
            ->add('acceptPixOnDelivery', CheckboxType::class, [
                'required' => false,
                'label' => 'Pix Presencial',
                'disabled' => $this->guard->isMethodLocked($profile, PaymentMethod::PIX_DELIVERY)
            ]);
    }

    /**
     * Filtra os Gateways baseados nas ConnectedAccounts do perfil
     */
    private function getAvailableGateways(WorkspaceProfile $profile, string $method): array
    {
        $available = [];
        foreach ($profile->getConnectedAccounts() as $account) {
            if (!$account->getStatus()->isFullyActive()) {
                continue;
            }

            $canSupport = match($method) {
                'pix' => $account->isAllowPix(),
                'card' => $account->isAllowCreditCard(),
                'ticket' => $account->isAllowTicket(),
                default => false
            };

            if ($canSupport) {
                $gateway = $account->getGateway();
                $available[$gateway->value] = $gateway;
            }
        }
        
        return array_values($available);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PaymentMethods::class,
        ]);
        $resolver->setRequired('profile');
        $resolver->setAllowedTypes('profile', WorkspaceProfile::class);
    }
}