<?php
// src/Security/User/UserCryptoManager.php

namespace App\Security\User;

use App\Core\Storage\User\UserStorageFactory;
use App\Entity\User;
use App\Security\Crypto\EncryptedVault;
use App\Security\EncryptionKeyManager;

class UserCryptoManager
{
    public function __construct(
        private UserStorageFactory $userStorageFactory,
        private EncryptionKeyManager $encryptionKeyManager,
        private EncryptedVault $encryptedVault
    ) {
    }

    /**
     * Gera e armazena uma chave de criptografia única para o usuário em seu diretório privado.
     */
    public function generateAndStoreUserKey(User $user): void
    {
        $userStorage = $this->userStorageFactory->create($user);
        $this->encryptionKeyManager->generateAndStore($userStorage->getPrivateDirectory());
    }

    /**
     * Criptografa dados para um usuário específico.
     */
    public function encrypt(mixed $data, User $user): string
    {
        // Usa o método privado para obter a chave
        $key = $this->getUserEncryptionKey($user);
        
        // Prepara os dados (converte resource para string, se necessário)
        $stringData = $this->prepareDataToString($data);

        return $this->encryptedVault->encrypt($stringData, $key);
    }

    /**
     * Decriptografa dados para um usuário específico.
     */
    public function decrypt(string $encryptedData, User $user): string
    {
        // Usa o método privado para obter a chave
        $key = $this->getUserEncryptionKey($user);

        return $this->encryptedVault->decrypt($encryptedData, $key);
    }
    
    /**
     * Método privado para obter a chave de criptografia de um usuário.
     * Centraliza a lógica que era repetida.
     */
    private function getUserEncryptionKey(User $user): string
    {
        $userStorage = $this->userStorageFactory->create($user);
        
        return $this->encryptionKeyManager->get($userStorage->getPrivateDirectory());
    }

    /**
     * Converte um resource para string, se necessário.
     */
    private function prepareDataToString(mixed $data): string
    {
        if (is_resource($data)) {
            $data = stream_get_contents($data);
        }

        return (string) $data;
    }
}