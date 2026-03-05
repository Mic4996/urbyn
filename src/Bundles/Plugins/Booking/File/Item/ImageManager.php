<?php

namespace App\Bundles\Plugins\Booking\File\Item;

use App\Bundles\Core\Config\AppConfig;
use App\Bundles\Plugins\Booking\Config\ItemImageConfig;
use App\Bundles\Core\Enum\Platform\MediaFormat;
use App\Core\Storage\AbstractUploadManager;
use App\Core\Storage\ResizeImage;
use App\Provider\UserProvider;
use phpDocumentor\Reflection\DocBlock\Tags\Throws;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Psr\Log\LoggerInterface;

/**
 * Gerencia a manipulação de arquivos de imagem de items do plugin Booking.
 */
final class ImageManager extends AbstractUploadManager
{
    private const IMAGE_DIRECTORY = '/booking/items/images/';

    public function __construct(
        AppConfig $appConfig,
        private readonly ItemImageConfig $imageConfig,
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
            $config = $this->imageConfig->getProportionData($type->value);
            if ($config && $config['width'] === $width && $config['height'] === $height) {
                return $type;
            }
        }

        $this->logger->warning("Dimensões de imagem não permitidas", [
            'width' => $width,
            'height' => $height,
            'checked_proportions' => array_keys($this->imageConfig->getViewports('')) // debug
        ]);

        throw new \InvalidArgumentException("As dimensões da imagem não são permitidas.");
    }

    /**
     * Salva, corta e redimensiona uma imagem enviada usando a classe ResizeImage.
     *
     * @param UploadedFile $file O arquivo enviado
     * @param array $cropData Dados de corte (topLeftX, topLeftY, bottomRightX, bottomRightY, zoom)
     * @return string Caminho relativo da imagem
     *
     * @throws \InvalidArgumentException Se os dados de corte forem inválidos
     * @throws \RuntimeException Se ocorrer erro ao processar ou mover a imagem
     */
    public function saveCroppedImage(UploadedFile $file, array $cropData): string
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

            $this->logger->info("Iniciando processamento da imagem de item reservável para usuário {userId}", ['userId' => $userId]);

            // Diretório final
            $userDir = $this->getImageDir();

            // Gera nome único
            $newFilename = uniqid('img_') . '.' . $file->guessExtension();
            $finalFilePath = $userDir . '/' . $newFilename;

            // Move o arquivo temporário
            try {
                $file->move($userDir, $newFilename);
            } catch (\Exception $e) {
                throw new \RuntimeException("Erro ao mover a imagem do item reservável (Booking): " . $e->getMessage());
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

                $this->logger->info("Imagem de item reservável processada com sucesso para usuário {userId}", [
                    'userId' => $userId,
                    'filename' => $newFilename,
                    'path' => $finalFilePath,
                ]);

                // Retorna caminho relativo
                return $userId . self::IMAGE_DIRECTORY . $newFilename;

            } catch (\Exception $e) {
                if (file_exists($finalFilePath)) {
                    unlink($finalFilePath);
                }
                throw new \RuntimeException("Erro ao processar a imagem do item reservável (Booking): " . $e->getMessage());
            }

        } catch (\Exception $e) {
            $this->logger->error("Erro ao salvar a imagem de item reservável para usuário {userId}: {message}", [
                'message' => $e->getMessage(),
                'exception' => $e,
                'userId' => $userId
            ]);
            throw $e;
        }
    }

    private function getImageDir(): string
    {
        $imagePath = sprintf('%s%s', $this->getUserUploadsDir(), self::IMAGE_DIRECTORY);
        $this->ensureDirectoryExists($imagePath);
        return $imagePath;
    }

}