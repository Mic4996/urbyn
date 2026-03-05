<?php

namespace App\Bundles\Core\File;

use App\Bundles\Core\Config\AppConfig;
use App\Bundles\Core\Config\UserAvatarConfig;
use App\Bundles\Core\Enum\Platform\MediaFormat;
use App\Core\Storage\AbstractUploadManager;
use App\Core\Storage\ResizeImage;
use App\Provider\UserProvider;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Psr\Log\LoggerInterface;

/**
 * Gerencia a manipulação de arquivos de avatar de perfis de usuários.
 */
final class UserAvatarManager extends AbstractUploadManager
{
    private const AVATAR_DIRECTORY = 'avatar';

    public function __construct(
        AppConfig $appConfig,
        private readonly UserAvatarConfig $avatarConfig,
        UserProvider $userProvider,
        Filesystem $filesystem,
        LoggerInterface $logger
    ) {
        parent::__construct($appConfig, $userProvider, $filesystem, $logger);
    }

    /**
     * Valida as dimensões comparando com o que está definido no YAML dinamicamente.
     */
    public function getImageProportionType(int $width, int $height): MediaFormat 
    {
        // Iteramos sobre os tipos possíveis no Enum
        foreach (MediaFormat::cases() as $type) {
            $config = $this->avatarConfig->getProportionData($type->value);
            if ($config && $config['width'] === $width && $config['height'] === $height) {
                return $type;
            }
        }

        $this->logger->warning("Dimensões de imagem não permitidas", [
            'width' => $width,
            'height' => $height,
            'checked_proportions' => array_keys($this->avatarConfig->getViewports('')) // debug
        ]);

        throw new \InvalidArgumentException("As dimensões da imagem não são permitidas.");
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
    public function saveAvatar(UploadedFile $file, array $cropData): string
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

            // Validar dimensões da imagem
            $this->getImageProportionType($cropData['width'] ??= 0, $cropData['height'] ??= 0);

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

}