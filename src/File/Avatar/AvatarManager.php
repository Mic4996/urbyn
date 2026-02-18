<?php

namespace App\File\Avatar;

use App\Core\Storage\AbstractUploadManager;
use App\Core\Storage\ResizeImage;
use App\Core\Storage\UserStorageInterface;
use App\Provider\UserProvider;
use App\Service\User\AvatarConfiguration;
use phpDocumentor\Reflection\DocBlock\Tags\Throws;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Psr\Log\LoggerInterface;

/**
 * Gerencia a manipulação de arquivos de avatar de perfis de usuários.
 */
final class AvatarManager extends AbstractUploadManager implements UserStorageInterface
{
    private const AVATAR_DIRECTORY = 'avatar';
    private array $avatarSquare;

    public function __construct(
        string $baseUploadsDir,
        string $baseInternalFilesDir,
        AvatarConfiguration $avatarConfig,
        UserProvider $userProvider,
        Filesystem $filesystem,
        LoggerInterface $logger
    ) {
        parent::__construct($baseUploadsDir, $baseInternalFilesDir, $userProvider, $filesystem, $logger);
        $this->avatarSquare = $avatarConfig->getSquare();
    }

    /**
     * Salva, corta e redimensiona uma avatar enviada usando a classe ResizeImage.
     *
     * @param UploadedFile $file O arquivo enviado
     * @param array $cropData Dados de corte (topLeftX, topLeftY, bottomRightX, bottomRightY, zoom)
     * @return string Caminho relativo da logo salva (ex: userId/avatar/filename)
     *
     * @throws \InvalidArgumentException Se os dados de corte forem inválidos
     * @throws \RuntimeException Se ocorrer erro ao processar ou mover a imagem
     */
    public function saveCroppedAvatar(UploadedFile $file, array $cropData): string
    {
        try {
            $userId = $this->userProvider->getUser()->getId();

            // Validação dos dados de corte, zoom e dimensões
            $requiredCropKeys = ['topLeftX', 'topLeftY', 'bottomRightX', 'bottomRightY', 'zoom', 'width', 'height'];
            foreach ($requiredCropKeys as $key) {
                if (!isset($cropData[$key])) {
                    throw new \InvalidArgumentException("Dados de corte incompletos: '$key' ausente.");
                }
            }

            // Validar dimensões do avatar
            $width = $cropData['width'] ??= 0;
            $height = $cropData['height'] ??= 0;

            // Refatoração da validação
            $requiredWidth = $this->avatarSquare['width'];
            $requiredHeight = $this->avatarSquare['height'];

            // Verificação mais robusta: garante que a imagem seja um quadrado
            // e que suas dimensões sejam exatamente as requeridas.
            if ((int) $width !== $requiredWidth || (int) $height !== $requiredHeight) {
                $this->logger->warning("Dimensões de avatar não permitidas", [
                    'width' => $width,
                    'height' => $height,
                    'requiredWidth' => $requiredWidth,
                    'requiredHeight' => $requiredHeight
                ]);
                throw new \InvalidArgumentException("As dimensões da imagem não são permitidas para avatar. O tamanho deve ser {$requiredWidth}x{$requiredHeight} pixels.");
            }
            
            $this->logger->info("Iniciando processamento do avatar para usuário {userId}", ['userId' => $userId]);

            // Diretório final: /public/uploads/{userId}/avatar
            $userDir = $this->getAvatarDir();

            // Gera nome único
            $newFilename = uniqid('avatar_') . '.' . $file->guessExtension();
            $finalFilePath = $userDir . '/' . $newFilename;

            // Move o arquivo temporário
            try {
                $file->move($userDir, $newFilename);
            } catch (\Exception $e) {
                throw new \RuntimeException("Erro ao mover o avatar: " . $e->getMessage());
            }

            // Processa imagem
            try {
                $resize = new ResizeImage($finalFilePath);

                $points = [
                    $cropData['topLeftX'],
                    $cropData['topLeftY'],
                    $cropData['bottomRightX'],
                    $cropData['bottomRightY']
                ];
                $zoom = $cropData['zoom'];
                $resize->cropImageByPointsOnZoom($points, $zoom, $cropData['width'], $cropData['height']);
                $resize->saveImage($finalFilePath);

                $this->logger->info("Logo salva", [
                    'userId' => $userId,
                    'filename' => $newFilename,
                    'path' => $finalFilePath,
                ]);

                // Retorna caminho relativo
                return $userId . '/' . self::AVATAR_DIRECTORY . '/' . $newFilename;

            } catch (\Exception $e) {
                if (file_exists($finalFilePath)) {
                    unlink($finalFilePath);
                }
                throw new \RuntimeException("Erro ao processar a imagem de avatar: " . $e->getMessage());
            }

        } catch (\Exception $e) {
            $this->logger->error("Erro ao salvar avatar: {message}", [
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    private function getAvatarDir(): string
    {
        $avatarPath = sprintf('%s/%s', $this->getUserUploadsDir(), self::AVATAR_DIRECTORY);
        $this->ensureDirectoryExists($avatarPath);
        return $avatarPath;
    }

    public function deleteAvatar(?string $filePath): void
    {
        if (!$filePath) {
            return;
        }

        $filePath = ltrim($filePath, '/');
        // Reconstrói o caminho absoluto a partir do caminho salvo no banco
        $fullPath = $this->baseUploadsDir . '/' . $filePath;

        if (!$this->filesystem->exists($fullPath)) {
            $this->logger->warning(sprintf('Avatar não encontrada para exclusão: %s', $fullPath));
            return;
        }

        $this->filesystem->remove($fullPath);
    }
}