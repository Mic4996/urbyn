<?php
// src/Core/Storage/User/UserStorageManager.php

namespace App\Core\Storage\User;

use App\Entity\User;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;

class UserStorageManager
{
    public function __construct(
        private Filesystem $filesystem,
        private string $publicUploadsDirectory,
        private string $privateStorageDirectory
    ) {
    }

    /**
     * Obtém ou cria o diretório PRIVADO específico para um usuário.
     * Ex: /var/storage/22/
     *
     * @param User $user O usuário para o qual o diretório será criado.
     * @return string O caminho absoluto para o diretório privado do usuário.
     */
    public function getOrCreateUserPrivateDirectory(User $user): string
    {
        // Constrói o caminho baseado no ID do usuário para garantir unicidade.
        $path = $this->privateStorageDirectory . '/' . $user->getId();
        $this->prepareDirectory($path);

        return $path;
    }

    /**
     * Obtém ou cria um subdiretório dentro da pasta PÚBLICA de uploads.
     * Ex: /public/uploads/avatars/
     *
     * @param string $subdirectory O nome do subdiretório (ex: 'avatars', 'documents').
     * @return string O caminho absoluto para o diretório público de uploads.
     */
    public function getOrCreatePublicUploadsDirectory(string $subdirectory): string
    {
        $path = $this->publicUploadsDirectory . '/' . $subdirectory;
        $this->prepareDirectory($path);

        return $path;
    }

    private function prepareDirectory(string $path): void
    {
        try {
            $this->filesystem->mkdir($path, 0755);
        } catch (IOExceptionInterface $exception) {
            throw new \RuntimeException(sprintf('Falha ao criar o diretório em "%s"', $path), 0, $exception);
        }
    }
}