<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\DTO\AddressDTO;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAddress;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAddressRepository;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class CommercialAddressService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly CommercialAddressRepository $addressRepository,
        private readonly EntityManagerInterface $em
    ) {}

    public function save(AddressDTO $addressDTO, CommercialAccount $account, ?CommercialAddress $address = null): void {

        if ($address === null) {
            $this->create($addressDTO, $account);
        } else {
            $this->update($addressDTO, $account, $address);
        }
    }

    public function create(AddressDTO $addressDTO, CommercialAccount $commercialAccount): void
    {
        try {

            // Cria um novo endereço e associa ao perfil
            $commerciaAddress = new CommercialAddress();

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($commerciaAddress, $commercialAccount, $addressDTO) {
                $commerciaAddress->setCommercialAccount($commercialAccount);
                $this->saveAddressFromForm($em, $commerciaAddress, $commercialAccount, $addressDTO);
            });

        } catch (\Throwable $e) {
            $this->logger->error("Algo deu errado, Não foi possivel salvar o novo endereço.", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    private function saveAddressFromForm(EntityManagerInterface $entityManager, CommercialAddress $commercialAddress, CommercialAccount $commercialAccount, AddressDTO$addressDTO): CommercialAddress
    {
        // Extrai os dados do formulário para o objeto Address
        $this->hydrateAddressFromForm($commercialAddress, $addressDTO);

        // Adiciona o endereço ao perfil se for uma nova associação
        if (!$commercialAccount->getAddresses()->contains($commercialAddress)) {
            $commercialAccount->addAddress($commercialAddress);
        }

        // Aplica a lógica para definir qual endereço é o principal
        $wantsToBeMain = $addressDTO->isMainAddress;
        $this->manageMainAddress($entityManager, $commercialAddress, $commercialAccount, $wantsToBeMain);

        // Persiste o objeto Address no banco de dados
        $entityManager->persist($commercialAddress);

        return $commercialAddress;
    }

    private function hydrateAddressFromForm(CommercialAddress $commercialAddress, AddressDTO $addressDTO): void
    {
        $commercialAddress
            ->setName($addressDTO->name)
            ->setStreet($addressDTO->street)
            ->setNumber($addressDTO->number)
            ->setNeighborhood($addressDTO->neighborhood)
            ->setComplement($addressDTO->complement)
            ->setCity($addressDTO->city)
            ->setState($addressDTO->state)
            ->setPostalCode($addressDTO->postalCode)
            ->setCoordsLat($addressDTO->coordsLat)
            ->setCoordsLng($addressDTO->coordsLng);
    }

    private function manageMainAddress(EntityManagerInterface $entityManager, CommercialAddress $addressToSave, CommercialAccount $commercialAccount, bool $wantsToBeMain): void
    {
        $addresses = $commercialAccount->getAddresses();

        // Se este é o único endereço, ele OBRIGATORIAMENTE é o principal.
        if ($addresses->count() === 1) {
            $addressToSave->setIsMainAddress(true);
            return;
        }

        // Define o estado do endereço atual baseado na intenção do usuário.
        $addressToSave->setIsMainAddress($wantsToBeMain);

        // O usuário quer que este seja o principal.
        // Precisamos garantir que qualquer outro endereço principal seja desmarcado.
        if ($wantsToBeMain) {
            foreach ($addresses as $address) {
                if ($address !== $addressToSave && $address->isMainAddress()) {
                    $address->setIsMainAddress(false);
                    $entityManager->persist($address);
                }
            }
        }

        /* // (Garantia de Integridade): Após as operações, verifica se ainda existe um principal.
        // Isso só é necessário se o usuário tentou desmarcar o único endereço principal.
        $hasMainAddress = $addresses->exists(fn($_, CommercialAddress $addr) => $addr->isMainAddress());

        if (!$hasMainAddress) {
            // Se NENHUM endereço for principal, promove o primeiro candidato válido.
            $newMain = $addresses->filter(fn($_, CommercialAddress $addr) => $addr !== $addressToSave)->first();
            
            // Se encontrarmos um candidato (o que sempre deve acontecer se count > 1), o promovemos.
            if ($newMain) {
                $newMain->setIsMainAddress(true);
                $entityManager->persist($newMain);
            } else {
                // Este 'else' é uma segurança extra. Na prática, se count > 1, ele nunca deve ser
                // atingido, mas caso aconteça, o endereço que estamos salvando se torna o principal.
                $addressToSave->setIsMainAddress(true);
            }
        } */
    }

    public function update(AddressDTO $addressDTO, CommercialAccount $commercialAccount, CommercialAddress $commercialAddress): void 
    {
        try {

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($commercialAddress, $addressDTO, $commercialAccount) {
                $this->saveAddressFromForm($em, $commercialAddress, $commercialAccount, $addressDTO);
            });

        } catch (\Throwable $e) {
            $this->logger->error("Algo deu errado, Não foi possivel atualizar o endereço.", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Remove um endereço e garante a integridade da conta.
     * @throws UserFacingException Se for o único endereço principal.
     */
    public function delete(CommercialAddress $commercialAddress): void
    {
        try {
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($commercialAddress) {
                $account = $commercialAddress->getCommercialAccount();
                $isMain = $commercialAddress->isMainAddress();
                $totalAddresses = $account->getAddresses()->count();

                // Verifica se é o único endereço
                if ($totalAddresses === 1) {
                    throw new UserFacingException('Não é possível remover o único endereço principal do seu perfil.');
                }
                
                // Remove o endereço
                $em->remove($commercialAddress);
                $em->flush();

                // Se o endereço principal foi removido, promove um novo
                if ($isMain) {
                    // Após a remoção (no flush), a contagem de endereços será $totalAddresses - 1
                    // Encontra o primeiro endereço restante para promovê-lo
                    $addresses = $account->getAddresses()->filter(
                        fn(CommercialAddress $addr) => $addr->getId() !== $commercialAddress->getId()
                    );

                    $newMain = $addresses->first();
                    
                    if ($newMain) {
                        $newMain->setIsMainAddress(true);
                        $em->persist($newMain);
                    }
                }
            });
        } catch (UserFacingException $ufe) {
            throw $ufe;
        } catch (\Throwable $e) {
            $this->logger->error("Algo deu errado, não foi possível excluir o endereço.", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}
