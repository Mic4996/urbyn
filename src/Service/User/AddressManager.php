<?php
// src/Service/User/AddressManager.php

namespace App\Service\User;

use App\DTO\User\AddressDTO;
use App\Entity\User;
use App\Entity\UserAddress;
use App\Exception\UserFacingException;
use App\Repository\UserAddressRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class AddressManager
{
    public function __construct(
        private UserAddressRepository $addressRepository,
        private EntityManagerInterface $em,
        private LoggerInterface $logger
    ) {}

    /**
     * Busca o endereço de um utilizador e retorna os dados descriptografados.
     * Retorna null se o utilizador não tiver um endereço.
     */
    public function getAddress(User $user): ?UserAddress
    {
        return $this->addressRepository->findOneBy(['user' => $user]);
    }
    /**
     * Atualiza ou cria um endereço para um utilizador a partir de um DTO.
     */
    public function update(User $user, AddressDTO $dto): void
    {
        try {
            $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($user, $dto) {
                // Encontra o endereço existente ou cria um novo.
                $address = $this->getAddress($user) ?? new UserAddress();
                $address->setUser($user);

                // Usa o método do DTO para aplicar os dados à entidade.
                $dto->applyToEntity($address);

                // Persiste a entidade (nova ou atualizada).
                $em->persist($address);
            });
        } catch (\Throwable $e) {
            $this->logger->error('Falha inesperada ao atualizar o endereço do utilizador.', [
                'user_id' => $user->getId(),
                'error' => $e->getMessage(),
            ]);
            
            throw new UserFacingException('Ocorreu um erro ao salvar o seu endereço. Por favor, tente novamente.', 0, $e);
        }
    }

}