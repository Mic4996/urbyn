<?php

namespace App\File\EncryptionKey;

use App\Core\Storage\AbstractUploadManager;
use App\Core\Storage\UserStorageInterface;
use App\Provider\UserProvider;
use Symfony\Component\Filesystem\Filesystem;
use Psr\Log\LoggerInterface;

final class EncryptionKeyManager extends AbstractUploadManager implements UserStorageInterface
{
    private const KEYS_DIRECTORY = 'keys';
    private const KEY_FILENAME = '/encryption_key.bin';

    public function __construct(
        string $baseUploadsDir,
        string $baseInternalFilesDir,
        UserProvider $userProvider,
        Filesystem $filesystem,
        LoggerInterface $logger
    ) {
        parent::__construct($baseUploadsDir, $baseInternalFilesDir, $userProvider, $filesystem, $logger);
    }

    public function generateAndStore(int $userId): string
    {
        $userDir = $this->getEncryptionKeyDir($userId);
        $key = random_bytes(\SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $path = $userDir . self::KEY_FILENAME;
        file_put_contents($path, $key);
        chmod($path, 0600);

        return $path;
    }

    public function get(int $userId): string
    {
        $userDir = $this->getEncryptionKeyDir($userId);
        $path = $userDir . self::KEY_FILENAME;

        if (!file_exists($path)) {
            return $this->generateAndStore($userId);
        }

        $key = file_get_contents($path);
        if ($key === false || strlen($key) !== \SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \RuntimeException("Chave de criptografia inválida em: $path");
        }

        return $key;
    }

    private function getEncryptionKeyDir(int $userId): string
    {
        $filePath = sprintf('%s/%s', $this->getUserInternalFilesDir($userId), self::KEYS_DIRECTORY);
        $this->ensureDirectoryExists($filePath);
        return $filePath;
    }

    public function deleteEncryptionKey(?string $filePath): void
    {
        if (!$filePath) {
            return;
        }

        $filePath = ltrim($filePath, '/');
        $fullPath = $this->baseInternalFilesDir . '/' . $filePath;

        if (!$this->filesystem->exists($fullPath)) {
            $this->logger->warning(sprintf('Arquivo de EncryptionKey não encontrado para exclusão: %s', $fullPath));
            return;
        }

        $this->filesystem->remove($fullPath);
    }

}
