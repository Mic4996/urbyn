<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\PixAccount;
use App\Bundles\PaymentBundle\Repository\PixAccountRepository;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class PixAccountService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PixAccountRepository $pixAccountRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Retorna a conta Pix associada a um perfil de workspace.
     *
     * @param WorkspaceProfile $profile O perfil do workspace.
     * @return PixAccount|null A conta Pix ou null se não encontrada.
     */
    public function getPixAccount(WorkspaceProfile $profile): ?PixAccount
    {
        return $this->pixAccountRepository->findOneBy(['profile' => $profile]);
    }

    /**
     * Salva ou atualiza uma conta Pix para um perfil de workspace.
     *
     * @param PixAccount $pixAccount A entidade PixAccount a ser salva.
     * @param WorkspaceProfile $profile O perfil do workspace ao qual a conta Pix pertence.
     */
    public function savePixAccount(PixAccount $pixAccount, WorkspaceProfile $profile): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($pixAccount, $profile) {
            // Assegura a consistência nos dois lados da relação
            $pixAccount->setProfile($profile);
            $profile->setPixAccount($pixAccount);

            $em->persist($pixAccount);
            $em->flush();
        });
    }
}