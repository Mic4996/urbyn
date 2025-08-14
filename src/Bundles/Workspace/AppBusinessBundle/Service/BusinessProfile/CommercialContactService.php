<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialContact;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use App\Exception\UserFacingException;

class CommercialContactService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly CommercialContactRepository $contactRepository,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Salva os dados de contato do perfil comercial.
     *
     * @param FormInterface $form O formulário com os dados.
     * @param CommercialAccount $commercialAccount O perfil comercial a ser atualizado.
     * @throws UserFacingException
     * @throws \Throwable
     */
    public function saveContact(FormInterface $form, CommercialAccount $commercialAccount): void
    {
        try {
            // Cria um novo contato ou usa o existente
            $contact = $commercialAccount->getContact() ?? (new CommercialContact())->setCommercialAccount($commercialAccount);

            $email = $form->get('email')->getData();
            $phone = $form->get('phone')->getData();
            $phoneIsWhatsapp = $form->get('phoneIsWhatsapp')->getData();

            $contact->setPhone($phone)
                 ->setEmail($email)
                 ->setPhoneIsWhatsapp($phoneIsWhatsapp);
            
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($commercialAccount, $contact) {
                // Sincroniza a relação no lado do perfil
                $commercialAccount->setContact($contact);
                $em->persist($commercialAccount);
                $em->persist($contact);
            });

        } catch (\Throwable $e) {
            $this->logger->error("Algo deu errado, não foi possivel salvar os dados de contato.", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new UserFacingException("Algo deu errado, Não foi possivel atualizar os dados de contato.");
        }
    }
}
