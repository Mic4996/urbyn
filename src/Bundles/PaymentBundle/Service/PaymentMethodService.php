<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class PaymentMethodService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Atualiza as configurações de métodos de pagamento.
     */   
    public function configurePaymentMethods(
        PaymentMethodSetting $formData,
        WorkspaceProfile $profile,
    ): void {
        try {
            $settings = $profile->getPaymentMethodSetting();

            if ($settings === null) {
                $settings = new PaymentMethodSetting();
                $settings->setProfile($profile);
            }

            $enableOnline = $formData->getEnableOnlinePayment();

            // Referências das contas
            $stripeAccount = $profile->getConnectedAccountByGateway(Gateway::STRIPE);
            $mercadopagoAccount = $profile->getConnectedAccountByGateway(Gateway::MERCADOPAGO);

            // Validação de segurança e prontidão
            $preferredGateway = $profile->getPreferredGateway();
            if ($enableOnline && $preferredGateway !== null) {
                $isReady = false;

                if ($preferredGateway === Gateway::STRIPE) {
                    $isReady = $stripeAccount?->isFullyEnabled() ?? false;
                } elseif ($preferredGateway === Gateway::MERCADOPAGO) {
                    $isReady = $mercadopagoAccount?->isFullyEnabled() ?? false;
                }

                if (!$isReady) {
                    $enableOnline = false;
                    $preferredGateway = null;
                }
            }

            // Sincroniza o bit "isDefault" nas entidades de conta
            // Se o pagamento online estiver desligado, ambos devem ser false.
            if ($stripeAccount) {
                $stripeAccount->setIsDefault($enableOnline && $preferredGateway === Gateway::STRIPE);
            }

            if ($mercadopagoAccount) {
                $mercadopagoAccount->setIsDefault($enableOnline && $preferredGateway === Gateway::MERCADOPAGO);
            }

            // Atualiza os dados de configuração
            $settings->setEnableOnlinePayment($enableOnline && $preferredGateway !== null);
            $settings->setAcceptCardOnDelivery($formData->isAcceptCardOnDelivery());
            $settings->setAcceptCash($formData->isAcceptCash());
            $settings->setAcceptPixOnDelivery($formData->isAcceptPixOnDelivery());

            // Persistência atômica
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($settings, $stripeAccount, $mercadopagoAccount) {
                $em->persist($settings);
                
                if ($stripeAccount) {
                    $em->persist($stripeAccount);
                }
                
                if ($mercadopagoAccount) {
                    $em->persist($mercadopagoAccount);
                }
            });

        } catch (\Throwable $e) {
            $this->logger->error("[PaymentBundle]: Erro ao salvar as configurações de métodos de pagamento.", [
                'error' => $e->getMessage(),
                'profile_id' => $profile->getId()
            ]);
            throw $e;
        }
    }

}