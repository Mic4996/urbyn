<?php

namespace App\Core\Storage;

interface UserStorageInterface
{
    /**
     * Retorna o diretório público de uploads.
     */
    public function getUserUploadsDir(?int $userId = null): string;

    /**
     * Retorna o diretório privado/interno.
     */
    public function getUserInternalFilesDir(?int $userId = null): string;
    
    /**
     * Método utilitário para remover arquivos com segurança.
     */
    public function deleteFile(?string $relativePath): void;
}