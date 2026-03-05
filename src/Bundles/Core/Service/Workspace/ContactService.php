<?php

namespace App\Bundles\Core\Service\Workspace;

use App\Bundles\Core\Entity\Workspace\Contact;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use App\Exception\UserFacingException;

class ContactService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Salva os dados de contato do perfil comercial.
     *
     * @param FormInterface $form O formulário com os dados.
     * @param WorkspaceProfile $profile o perfil a ser atualizado.
     * @throws UserFacingException
     * @throws \Throwable
     */
    public function saveContact(FormInterface $form, WorkspaceProfile $profile): void
    {
        try {
            // Cria um novo contato ou usa o existente
            $contact = $profile->getContact() ?? (new Contact())->setProfile($profile);

            $email = $form->get('email')->getData();
            $billingEmail = $form->get('billingEmail')->getData();
            $phone = $form->get('phone')->getData();
            $phoneIsWhatsapp = $form->get('phoneIsWhatsapp')->getData();

            $contact->setPhone($phone)
                 ->setEmail($email)
                 ->setBillingEmail($billingEmail)
                 ->setPhoneIsWhatsapp($phoneIsWhatsapp);
            
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($profile, $contact) {
                // Sincroniza a relação no lado do perfil
                $profile->setContact($contact);
                $em->persist($profile);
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
