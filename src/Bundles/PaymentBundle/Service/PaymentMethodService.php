<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Repository\PixAccountRepository;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class PaymentMethodService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PixAccountRepository $pixAccountRepository,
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

            // Obtém as configurações de métodos de pagamento do perfil
            $settings = $profile->getPaymentMethodSetting();

            // Se não existir configurações, cria uma nova
            if ($settings === null) {
                $settings = new PaymentMethodSetting();
                $settings->setProfile($profile);
            }

            $settings->setEnableOnlinePayment($formData->getEnableOnlinePayment());
            $settings->setEnableManualPix($formData->getEnableManualPix());
            $settings->setEnableCashOnDelivery($formData->getEnableCashOnDelivery());

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($settings) {
                $em->persist($settings);
            });

        } catch (\Throwable $e) {
            $this->logger->error("[PaymentBundle]: Erro ao salvar as configurações de métodos de pagamento do perfil.", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

}