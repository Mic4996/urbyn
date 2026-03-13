<?php

namespace App\Bundles\Plugins\Booking\Validator;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspacePaymentValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Entity\PaymentMethods;
use App\Bundles\Plugins\Booking\Exception\BookingConfigurationException;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.workspace_payment_validator')]
class PaymentMethodsDependencyValidator implements WorkspacePaymentValidatorInterface
{
    public function __construct(private readonly BookingRepository $bookingRepository) {}

    public function validate(WorkspaceProfile $profile, PaymentMethods $targetSettings): void
    {
        $booking = $this->bookingRepository->findOneBy(['workspace' => $profile]);

        // Se o Booking não existe ou não está ativo, não há dependência de pagamento
        if (!$booking || !$booking->isActive()) {
            return;
        }

        // Verificar se existe PELO MENOS UM método ativo (Online ou Offline)
        $hasLocalActive = $targetSettings->isAcceptCash() || 
                          $targetSettings->isAcceptCardOnDelivery() || 
                          $targetSettings->isAcceptPixOnDelivery() ||
                          $targetSettings->isAcceptStoreCredit();

        // Para o Online, verificamos se há algum método com gateway definido
        $hasOnlineEnabled = $targetSettings->isPixOnlineEnabled() || 
                            $targetSettings->isCardOnlineEnabled() || 
                            $targetSettings->isTicketOnlineEnabled();

        if (!$hasLocalActive && !$hasOnlineEnabled) {
            throw new BookingConfigurationException(
                'Ação Negada: O Plugin de Reservas está ativo e exige pelo menos uma forma de pagamento habilitada.'
            );
        }

        // Se o gestor desativou o Local e deixou APENAS o Online, 
        // precisamos garantir que o Online tem infraestrutura real para funcionar.
        if ($hasOnlineEnabled && !$hasLocalActive) {
            $isValidOnline = $this->checkOnlineInfrastructure($profile, $targetSettings);

            if (!$isValidOnline) {
                throw new BookingConfigurationException(
                    'Ação Negada: Você desabilitou os pagamentos presenciais, mas sua infraestrutura de Pagamento Online não está configurada ou verificada corretamente.'
                );
            }
        }
    }

    /**
     * Valida se ao menos um dos métodos online ativados tem uma conta conectada válida.
     */
    private function checkOnlineInfrastructure(WorkspaceProfile $profile, PaymentMethods $settings): bool
    {
        $checks = [
            ['enabled' => $settings->isPixOnlineEnabled(), 'gateway' => $settings->getPixOnlineGateway()],
            ['enabled' => $settings->isCardOnlineEnabled(), 'gateway' => $settings->getCardOnlineGateway()],
            ['enabled' => $settings->isTicketOnlineEnabled(), 'gateway' => $settings->getTicketOnlineGateway()],
        ];

        foreach ($checks as $check) {
            if ($check['enabled'] && $check['gateway']) {
                $account = $profile->getConnectedAccountByGateway($check['gateway']);
                if ($account && $account->getStatus()->isFullyActive()) {
                    return true;
                }
            }
        }

        return false;
    }
}