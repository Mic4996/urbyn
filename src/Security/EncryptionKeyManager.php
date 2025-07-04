<?php

namespace App\Security;

class EncryptionKeyManager
{
    private const KEY_FILENAME = '/encryption_key.bin';

    public function generateAndStore(string $directory): string
    {
        $key = random_bytes(\SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $path = $directory . self::KEY_FILENAME;
        file_put_contents($path, $key);
        chmod($path, 0600);

        return $path;
    }

    public function get(string $directory): string
    {
        $path = $directory . self::KEY_FILENAME;

        if (!file_exists($path)) {
            return $this->generateAndStore($directory);
        }

        $key = file_get_contents($path);
        if ($key === false || strlen($key) !== \SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \RuntimeException("Chave de criptografia inválida em: $path");
        }

        return $key;
    }

}
