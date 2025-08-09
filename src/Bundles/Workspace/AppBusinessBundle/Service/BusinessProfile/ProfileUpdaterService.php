<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;

class ProfileUpdaterService
{

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Atualiza os dados de um perfil comercial.
     *
     * @param FormInterface $form O formulário com os dados a serem atualizados.
     * @param CommercialAccount $commercialAccount O perfil comercial a ser atualizado.
     * @throws UserFacingException Em caso de erro na lógica de negócio.
     * @throws \Throwable Em caso de erro inesperado.
     */
    public function update(FormInterface $form, CommercialAccount $commercialAccount): void
    {
        try {
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($form, $commercialAccount) {
                
                // Adicionar os dados do form ao objeto CommercialAccount
                $commercialAccount->setName($form->get('name')->getData())
                    ->setSlogan($form->get('slogan')->getData())
                    ->setCategory($form->get('category')->getData())
                    ->setSubcategory($form->get('subcategory')->getData());

                // O Doctrine fará as atualizações necessárias
                $em->persist($commercialAccount);
            });
        } catch (\Throwable $th) {
            if ($th instanceof UserFacingException) {
                throw $th;
            }
            $this->logger->error("Algo deu errado, não foi possível atualizar o perfil de negócio.", [
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
            ]);
            throw new UserFacingException("Algo deu errado, não foi possível atualizar o perfil de negócio.");
        }
    }
}
