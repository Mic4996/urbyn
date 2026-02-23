<?php

namespace App\Core\Storage;

use App\Bundles\Core\Config\AppConfig;
use App\Provider\UserProvider;
use Symfony\Component\Filesystem\Filesystem;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;

abstract class AbstractUploadManager implements UserStorageInterface
{
    public function __construct(
        protected readonly AppConfig $appConfig,
        protected readonly UserProvider $userProvider,
        protected readonly Filesystem $filesystem,
        protected readonly LoggerInterface $logger
    ) {}

    /**
     * Garante que o diretório exista com permissões corretas.
     */
    protected function ensureDirectoryExists(string $path): void
    {
        if (!$this->filesystem->exists($path)) {
            try {
                // Criamos com 0755 para segurança
                $this->filesystem->mkdir($path, 0755);
            } catch (IOExceptionInterface $exception) {
                $this->logger->critical("Erro ao criar diretório: {path}", [
                    'path' => $path,
                    'message' => $exception->getMessage()
                ]);
                throw new \RuntimeException("Falha na infraestrutura de arquivos.");
            }
        }
    }

    public function getUserUploadsDir(?int $userId = null): string
    {
        $id = $userId ?? $this->userProvider->getUser()->getId();
        $path = sprintf('%s/%d', rtrim($this->appConfig->getUploadsDir(), '/'), $id);
        
        $this->ensureDirectoryExists($path);
        return $path;
    }

    public function getUserInternalFilesDir(?int $userId = null): string
    {
        $id = $userId ?? $this->userProvider->getUser()->getId();
        $path = sprintf('%s/%d', rtrim($this->appConfig->getInternalFilesDir(), '/'), $id);
        
        $this->ensureDirectoryExists($path);
        return $path;
    }

    public function deleteFile(?string $relativePath): void
    {
        if (empty($relativePath)) {
            return;
        }

        // Normalização do path para evitar ataques de Directory Traversal
        $relativePath = ltrim(str_replace(['../', '..\\'], '', $relativePath), '/');
        $fullPath = sprintf('%s/%s', rtrim($this->appConfig->getUploadsDir(), '/'), $relativePath);

        if (!$this->filesystem->exists($fullPath)) {
            $this->logger->info('Tentativa de excluir arquivo inexistente: {path}', ['path' => $fullPath]);
            return;
        }

        try {
            $this->filesystem->remove($fullPath);
            $this->logger->debug('Arquivo removido com sucesso: {path}', ['path' => $fullPath]);
        } catch (IOExceptionInterface $e) {
            $this->logger->error('Falha ao remover arquivo: {path}', [
                'path' => $fullPath,
                'message' => $e->getMessage()
            ]);
        }
    }
}