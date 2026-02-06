<?php

namespace App\Bundles\Plugins\Booking\Validator;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspacePaymentValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\Plugins\Booking\Exception\BookingConfigurationException;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.workspace_payment_validator')]
class PaymentMethodsDependencyValidator implements WorkspacePaymentValidatorInterface
{
    public function __construct(private readonly BookingRepository $bookingRepository) {}

    public function validate(WorkspaceProfile $profile, PaymentMethodSetting $targetSettings): void
    {
        $booking = $this->bookingRepository->findOneBy(['workspace' => $profile]);

        // Se o Booking não existe ou não está aceitando pedidos, não bloqueamos
        if (!$booking || !$booking->isActive()) {
            return;
        }

        // Validar se o gestor está desativando TUDO (Online e Offline)
        $hasAnyMethod = $targetSettings->getEnableOnlinePayment() || $targetSettings->getEnableCashOnDelivery();

        if (!$hasAnyMethod) {
            throw new BookingConfigurationException(
                'Ação Negada: O Plugin Booking está ativo e precisa de pelo menos uma forma de recebimento habilitada (Online ou Na Entrega/Retirada).'
            );
        }

        // Validar integridade do Pagamento Online (se for a única opção restando)
        if ($targetSettings->getEnableOnlinePayment() && !$targetSettings->getEnableCashOnDelivery()) {
            $preferred = $profile->getPreferredGateway();
            $account = $preferred ? $profile->getConnectedAccountByGateway($preferred) : null;

            if (!$preferred || !$account || !$account->isFullyEnabled()) {
                throw new BookingConfigurationException(
                    'Ação Negada: Você está tentando habilitar apenas o Pagamento Online, mas sua conta de pagamento ainda não está configurada ou verificada.'
                );
            }
        }
    }
}