<?php
// src/Security/User/UserCryptoManager.php

namespace App\Security\User;

use App\Entity\User;
use App\File\EncryptionKey\EncryptionKeyManager;
use App\Security\Crypto\EncryptedVault;

class UserCryptoManager
{
    public function __construct(
        private EncryptionKeyManager $encryptionKeyManager,
        private EncryptedVault $encryptedVault
    ) {
    }

    /**
     * Gera e armazena uma chave de criptografia única para o usuário em seu diretório privado.
     */
    public function generateAndStoreUserKey(User $user): void
    {
        $this->encryptionKeyManager->generateAndStore($user->getId());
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
        return $this->encryptionKeyManager->get($user->getId());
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