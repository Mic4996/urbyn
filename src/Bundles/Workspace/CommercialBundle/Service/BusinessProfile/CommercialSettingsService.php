<?php

namespace App\Bundles\Workspace\CommercialBundle\Service\BusinessProfile;

use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialSettings;
use App\Bundles\Workspace\CommercialBundle\Repository\CommercialAccountRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\RouterInterface;

class CommercialSettingsService {

    public function __construct(
        private RouterInterface $router,
        private LoggerInterface $logger,
        private CommercialAccountRepository $commercialAccountRepository,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * Atualiza as configurações do perfil.
     * 
     * @param FormInterface $form O formulário com as configurações.
     * @param CommercialAccount $commercialAccount O perfil associado às configurações.
     * @param CommercialSettings|null $settings As configurações do perfil.
     * @param array|null $options Opções para o método.
     */
    public function updateSettings(FormInterface $form, CommercialAccount $commercialAccount, ?CommercialSettings $settings = null, ?array $options = null): void 
    {
        try {
            // Se não existir configurações, cria uma nova
            if ($settings === null) {
                $settings = new CommercialSettings();
                $settings->setCommercialAccount($commercialAccount);
            }

            // Define se o perfil está ativo
            if ($this->shouldShowField($options, 'isActive')) {
                $settings->setIsActive($form->get('isActive')->getData());
            }

            // Define a mensagem de ausência
            if ($this->shouldShowField($options, 'absenceMessage')) {
                $settings->setAbsenceMessage($form->get('absenceMessage')->getData());
            }    

            $this->entityManager->wrapInTransaction(function (EntityManagerInterface $em) use ($settings) {
                $em->persist($settings);
            });

        } catch (\Throwable $e) {
            $this->logger->error("Erro ao salvar as configurações do perfil de negocio", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Verifica se um campo deve ser manipulado.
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

}