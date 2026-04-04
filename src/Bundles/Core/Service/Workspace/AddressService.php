<?php

namespace App\Bundles\Core\Service\Workspace;

use App\Bundles\Core\Dto\Workspace\AddressDTO;
use App\Bundles\Core\Entity\Workspace\Address;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Event\Workspace\BeforeAddressDeletedEvent;
use App\Bundles\Core\Event\Workspace\BeforeWorkspaceAddressDeletedEvent;
use App\Bundles\Core\Event\Workspace\BeforeWorkspaceWeekdayHoursChangedEvent;
use App\Bundles\Core\Event\Workspace\WorkspaceStateChangedEvent;
use App\Bundles\Core\Form\Workspace\AddressFormType;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class AddressService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly FormFactoryInterface $formFactory,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly EventDispatcherInterface $dispatcher,
        private readonly EntityManagerInterface $em
    ) {}

    public function getNamedFormAddressEdit(string $id, AddressDTO $addressDTO): FormInterface
    {
        return $this->formFactory->createNamed('address_form_edit_' . $id, AddressFormType::class, $addressDTO, [
            'action' => $this->urlGenerator->generate('core_bundle.workspace_address.edit', [
                'id' => $id
            ]),
            'form_prefix' => 'address_form_edit_' . $id,
        ]);
    }

    public function create(AddressDTO $addressDTO, WorkspaceProfile $profile): void
    {
        try {

            // Cria um novo endereço e associa ao perfil
            $address = new Address();
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($address, $profile, $addressDTO) {
                $address->setProfile($profile);
                $this->saveAddressFromForm($em, $address, $profile, $addressDTO);
            });

        } catch (\Throwable $e) {
            $this->logger->error("Algo deu errado, Não foi possivel salvar o novo endereço.", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    private function saveAddressFromForm(EntityManagerInterface $entityManager, Address $address, WorkspaceProfile $profile, AddressDTO $addressDTO): Address
    {
        // Extrai os dados do formulário para o objeto Address
        $this->hydrateAddressFromForm($address, $addressDTO);

        // Adiciona o endereço ao perfil se for uma nova associação
        if (!$profile->getAddresses()->contains($address)) {
            $profile->addAddress($address);
        }

        // Aplica a lógica para definir qual endereço é o principal
        $wantsToBeMain = $addressDTO->isMainAddress;
        $this->manageMainAddress($entityManager, $address, $profile, $wantsToBeMain);

        // Persiste o objeto Address no banco de dados
        $entityManager->persist($address);

        return $address;
    }

    private function hydrateAddressFromForm(Address $address, AddressDTO $addressDTO): void
    {
        $address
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

    private function manageMainAddress(EntityManagerInterface $entityManager, Address $addressToSave, WorkspaceProfile $profile, bool $wantsToBeMain): void
    {
        $addresses = $profile->getAddresses();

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
    }

    public function update(AddressDTO $addressDTO, WorkspaceProfile $profile, Address $address): void 
    {
        try {

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($address, $profile, $addressDTO) {
                $this->saveAddressFromForm($em, $address, $profile, $addressDTO);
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
    public function delete(Address $address): void
    {
        try {
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($address) {

                // Dispara o Veto. Se algum plugin lançar exceção, nada abaixo executa.
                $this->dispatcher->dispatch(new BeforeWorkspaceAddressDeletedEvent($address), BeforeWorkspaceAddressDeletedEvent::NAME);

                $account = $address->getProfile();
                $isMain = $address->isMainAddress();
                
                // Removemos o endereço da collection
                $account->removeAddress($address);
                $totalAddressesRemaining = $account->getAddresses()->count();

                // Regra: Se era o único endereço, desativa a conta
                if ($totalAddressesRemaining === 0) {
                    $account->setIsActive(false);
                    $em->persist($account);
                
                    $this->dispatcher->dispatch(
                        new WorkspaceStateChangedEvent(
                            workspaceId: $account->getId(), 
                            isActive: false,
                            workspaceName: $account->getName(),
                            reason: 'Seu perfil foi desativado porque não possui endereços cadastrados. Adicione um novo endereço para reativá-lo.'
                        ),
                        WorkspaceStateChangedEvent::NAME
                    );
                } 
                // Regra: Se era o principal e ainda existem outros, promove o próximo
                elseif ($isMain && $totalAddressesRemaining > 0) {
                    $newMain = $account->getAddresses()->first();
                    $newMain->setIsMainAddress(true);
                    $em->persist($newMain);
                }

                // Executa a remoção e persiste todas as mudanças de estado de uma vez
                $em->remove($address);
                $em->flush();
            });
        } catch (UserFacingException $ufe) {
            throw $ufe;
        } catch (\Throwable $e) {
            $this->logger->error("Erro ao excluir endereço.", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
