<?php
// src/Core/Storage/User/UserStorageManager.php

namespace App\Core\Storage\User;

use App\Core\Storage\ResizeImage;
use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class UserStorageManager
{
    public function __construct(
        private Filesystem $filesystem,
        private LoggerInterface $logger,
        private string $publicUploadsDirectory,
        private string $privateStorageDirectory
    ) {
    }

    /**
     * Salva, corta e redimensiona um arquivo de avatar enviado usando a classe ResizeImage.
     * 
     * @param UploadedFile $file O arquivo enviado pelo usuário.
     * @param array $cropData Os dados de corte vindos do frontend (topLeftX, topLeftY, etc.).
     * @param string $userId ID do usuário para criar diretório específico
     * @return string O caminho relativo público do arquivo (userId/filename)
     * @throws \InvalidArgumentException Se os dados de corte forem inválidos
     * @throws \RuntimeException Se ocorrer erro ao processar a imagem
     */
    public function saveCroppedAvatar(UploadedFile $file, array $cropData, string $userId): string
    {
        try {
            // Validação básica do userId
            if (empty($userId)) {
                throw new \InvalidArgumentException("User ID não pode ser vazio");
            }

            // Validação dos dados de corte
            $requiredCropKeys = ['topLeftX', 'topLeftY', 'bottomRightX', 'bottomRightY', 'zoom'];
            foreach ($requiredCropKeys as $key) {
                if (!isset($cropData[$key])) {
                    throw new \InvalidArgumentException(sprintf(
                        "Dados de corte incompletos. Chave '%s' não encontrada", 
                        $key
                    ));
                }
            }

            $this->logger->info("Iniciando processamento de avatar para usuário {userId}", ['userId' => $userId]);

            // Cria/Certifica diretório de avatares
            $avatarsDirectory = $this->getOrCreatePublicUploadsDirectory('avatars');
            
            // Cria diretório específico do usuário se não existir
            $userDirectory = $avatarsDirectory . '/' . $userId;
            if (!file_exists($userDirectory)) {
                if (!mkdir($userDirectory, 0755, true)) {
                    throw new \RuntimeException("Falha ao criar diretório para o usuário");
                }
                $this->logger->debug("Diretório de avatar criado para usuário {userId}", ['userId' => $userId]);
            }

            // Gera nome único para o arquivo
            $newFilename = uniqid('avatar_') . '.' . $file->guessExtension();
            $finalFilePath = $userDirectory . '/' . $newFilename;

            $this->logger->debug("Movendo arquivo upload para {path}", ['path' => $finalFilePath]);
            
            // Move o arquivo uploadado
            try {
                $file->move($userDirectory, $newFilename);
            } catch (\Exception $e) {
                throw new \RuntimeException("Falha ao mover arquivo uploadado: " . $e->getMessage());
            }

            $this->logger->debug("Processando imagem com dados de corte", ['cropData' => $cropData]);
            
            // Processa a imagem
            try {
                $resizeObj = new ResizeImage($finalFilePath);
                
                $points = [
                    $cropData['topLeftX'],
                    $cropData['topLeftY'],
                    $cropData['bottomRightX'],
                    $cropData['bottomRightY']
                ];
                $zoom = $cropData['zoom'];
                
                // Tamanho final desejado para o avatar
                $finalWidth = 200;
                $finalHeight = 200;

                $resizeObj->cropImageByPointsOnZoom($points, $zoom, $finalWidth, $finalHeight);
                $resizeObj->saveImage($finalFilePath);
                
                $this->logger->info("Avatar processado com sucesso para usuário {userId}", ['userId' => $userId]);
                
                return $userId . '/' . $newFilename;
                
            } catch (\Exception $e) {
                // Remove o arquivo temporário em caso de erro
                if (file_exists($finalFilePath)) {
                    unlink($finalFilePath);
                }
                throw new \RuntimeException("Falha ao processar imagem: " . $e->getMessage());
            }
            
        } catch (\Exception $e) {
            $this->logger->error("Erro ao processar avatar: {message}", [
                'message' => $e->getMessage(),
                'userId' => $userId,
                'exception' => $e
            ]);
            throw $e;
        }
    }

    /**
     * Deleta um arquivo de avatar existente.
     */
    public function deleteAvatar(?string $filePath): void
    {
        if (!$filePath) {
            return;
        }

        $filePath = $this->publicUploadsDirectory . '/avatars/' . $filePath;

        if ($this->filesystem->exists($filePath)) {
            $this->filesystem->remove($filePath);
        }
    }

    /**
     * Obtém ou cria o diretório PRIVADO específico para um usuário.
     * Ex: /var/storage/22/
     */
    public function getOrCreateUserPrivateDirectory(User $user): string
    {
        $path = $this->privateStorageDirectory . '/' . $user->getId();
        $this->prepareDirectory($path);

        return $path;
    }

    /**
     * Obtém ou cria um subdiretório dentro da pasta PÚBLICA de uploads.
     * Ex: /public/uploads/avatars/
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
            $this->filesystem->mkdir($path);
        } catch (IOExceptionInterface $exception) {
            throw new \RuntimeException(sprintf('Falha ao criar o diretório em "%s"', $path), 0, $exception);
        }
    }
}