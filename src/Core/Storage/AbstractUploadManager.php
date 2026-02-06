<?php

namespace App\Core\Storage;

use App\Provider\UserProvider;
use Symfony\Component\Filesystem\Filesystem;
use Psr\Log\LoggerInterface;

/**
 * Classe base para gerenciar uploads de usuários com pastas separadas.
 */
abstract class AbstractUploadManager
{
    public function __construct(
        protected string $baseUploadsDir,
        protected string $baseInternalFilesDir,
        protected UserProvider $userProvider,
        protected Filesystem $filesystem,
        protected LoggerInterface $logger
    ) {
        $this->ensureDirectoryExists($this->baseUploadsDir);
        $this->ensureDirectoryExists($this->baseInternalFilesDir);
    }

    protected function ensureDirectoryExists(string $path): void
    {
        if (!$this->filesystem->exists($path)) {
            $this->filesystem->mkdir($path);
        }
    }

    public function getUserUploadsDir(?int $userId = null): string
    {
        return rtrim($this->baseUploadsDir, '/') . '/' . ($userId ?? $this->userProvider->getUser()->getId());
    }

    public function getUserInternalFilesDir(?int $userId = null): string
    {
        return rtrim($this->baseInternalFilesDir, '/') . '/' . ($userId ?? $this->userProvider->getUser()->getId());
    }

    public function deleteFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }

        $relativePath = ltrim($relativePath, '/');
        $fullPath = $this->baseUploadsDir . '/' . $relativePath;

        if (!$this->filesystem->exists($fullPath)) {
            $this->logger->warning('Arquivo não encontrado para exclusão: ' . $fullPath);
            return;
        }

        $this->filesystem->remove($fullPath);
    }
}
