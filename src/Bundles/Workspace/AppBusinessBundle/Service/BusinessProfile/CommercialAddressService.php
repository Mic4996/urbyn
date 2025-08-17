<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialContact;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAddressRepository;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use App\Exception\UserFacingException;

class CommercialAddressService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly CommercialAddressRepository $addressRepository,
        private readonly EntityManagerInterface $em
    ) {}

    public function create(FormInterface $form, CommercialAccount $commercialAccount): void
    {
        try {

            // Cria um novo endereço e associa ao perfil
            /* $address = new Address();

            $this->transactional(function (EntityManagerInterface $em) use ($address, $form, $profile) {
                $address->setProfile($profile);
                $this->saveAddressFromForm($em, $address, $form, $profile);
            }); */

        } catch (\Throwable $e) {
            $this->logger->error("Algo deu errado, Não foi possivel salvar o novo endereço.", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}
