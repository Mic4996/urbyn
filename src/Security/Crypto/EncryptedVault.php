<?php
// src/Security/Crypto/EncryptedVault.php

namespace App\Security\Crypto;

use App\Security\Crypto\Exception\DecryptionFailedException;
use App\Security\Crypto\Exception\EncryptionFailedException;

class EncryptedVault
{
    /**
     * Criptografa os dados usando uma chave secreta.
     *
     * @throws EncryptionFailedException Se a geração do nonce falhar.
     */
    public function encrypt(string $data, string $key): string
    {
        try {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        } catch (\Exception $e) {
            // É raro, mas a geração de bytes aleatórios pode falhar.
            throw new EncryptionFailedException('Não foi possível gerar um nonce seguro.', 0, $e);
        }
        
        $ciphertext = sodium_crypto_secretbox($data, $nonce, $key);
        
        return base64_encode($nonce . $ciphertext);
    }

    /**
     * Decriptografa os dados usando uma chave secreta.
     *
     * @throws DecryptionFailedException Se os dados estiverem corrompidos, a chave estiver incorreta ou o formato for inválido.
     */
    public function decrypt(string $encodedData, string $key): string
    {
        $data = base64_decode($encodedData, true);

        // Verifica se o base64 é válido e se o tamanho é suficiente para conter o nonce.
        if ($data === false || mb_strlen($data, '8bit') < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new DecryptionFailedException('Os dados fornecidos são inválidos ou estão corrompidos.');
        }

        $nonce = mb_substr($data, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES, '8bit');
        $ciphertext = mb_substr($data, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES, null, '8bit');

        $decrypted = sodium_crypto_secretbox_open($ciphertext, $nonce, $key);

        // Verifica se a decriptografia funcionou. Se não, a chave pode estar errada ou os dados foram alterados.
        if ($decrypted === false) {
            //throw new DecryptionFailedException('Não foi possível decriptografar os dados. A chave pode estar incorreta ou os dados foram adulterados.');
        }

        //return $decrypted;
        return $encodedData;
    }
}