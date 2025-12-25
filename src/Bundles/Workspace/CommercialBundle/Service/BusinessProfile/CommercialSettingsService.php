<?php

namespace App\Bundles\Workspace\CommercialBundle\Service\BusinessProfile;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialSettings;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;

class CommercialSettingsService {

    public function __construct(
        private LoggerInterface $logger,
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

            // Verificação rigorosa de endereço
            $hasAddress = !$commercialAccount->getAddresses()->isEmpty();

            if ($this->shouldShowField($options, 'isActive')) {
                $requestedStatus = (bool) $form->get('isActive')->getData();

                // Se ele quer ATIVAR mas não tem endereço
                if ($requestedStatus === true && !$hasAddress) {
                    // Garantimos que permaneça ou torne-se desativado
                    $settings->setIsActive(false);
                    
                    // Persistimos a desativação antes de lançar o erro para garantir integridade
                    $this->entityManager->persist($settings);
                    $this->entityManager->flush();

                    throw new UserFacingException("Não é possível ativar o perfil comercial sem ao menos um endereço cadastrado. O perfil foi mantido como desativado.");
                }

                // Se passar na validação, define o status vindo do form
                $settings->setIsActive($requestedStatus);
            }

            // Segurança Extra: Se por algum motivo o código chegar aqui e não houver endereço, 
            // forçamos a desativação independente do que veio no formulário.
            if (!$hasAddress && $settings->getIsActive()) {
                $settings->setIsActive(false);
                $this->entityManager->persist($settings);
                $this->entityManager->flush();
                
                throw new UserFacingException("O perfil comercial foi desativado automaticamente pois não possui endereços cadastrados.");
            }

            // Define a mensagem de ausência
            if ($this->shouldShowField($options, 'absenceMessage')) {
                $settings->setAbsenceMessage($form->get('absenceMessage')->getData());
            }
            // Persiste as configurações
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