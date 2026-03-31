<?php

namespace App\Bundles\Plugins\Booking\File\Category;

use App\Bundles\Core\Config\AppConfig;
use App\Bundles\Plugins\Booking\Config\CategoryMediaConfig;
use App\Bundles\Core\Enum\Platform\MediaFormat;
use App\Core\Storage\AbstractUploadManager;
use App\Core\Storage\ResizeImage;
use App\Provider\UserProvider;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Psr\Log\LoggerInterface;

/**
 * Gerencia a manipulação de imagens de categorias do plugin Booking.
 */
final class ImageManager extends AbstractUploadManager
{
    private const IMAGE_DIRECTORY = '/booking/categories/';

    public function __construct(
        AppConfig $appConfig,
        private readonly CategoryMediaConfig $imageConfig,
        UserProvider $userProvider,
        Filesystem $filesystem,
        LoggerInterface $logger
    ) {
        parent::__construct($appConfig, $userProvider, $filesystem, $logger);
    }

    /**
     * Valida as proporções conforme definido no CategoryMediaConfig (square ou banner)
     */
    public function getImageProportionType(int $width, int $height): MediaFormat 
    {
        foreach (MediaFormat::cases() as $type) {
            $config = $this->imageConfig->getProportionData($type->value);
            if ($config && (int)$config['width'] === $width && (int)$config['height'] === $height) {
                return $type;
            }
        }

        $this->logger->warning("Dimensões de categoria não permitidas", [
            'width' => $width,
            'height' => $height
        ]);

        throw new \InvalidArgumentException("As dimensões para esta imagem de categoria não são permitidas.");
    }

    /**
     * Processa o upload, corte e redimensionamento
     */
    public function saveCroppedImage(UploadedFile $file, array $cropData, $prefix = 'cat_'): string
    {
        try {
            $userId = $this->userProvider->getUser()->getId();

            // Validação mínima dos dados de crop vindos do front
            $requiredCropKeys = ['topLeftX', 'topLeftY', 'bottomRightX', 'bottomRightY', 'zoom', 'width', 'height'];
            foreach ($requiredCropKeys as $key) {
                if (!isset($cropData[$key])) {
                    throw new \InvalidArgumentException("Dados de corte incompletos: '$key' ausente.");
                }
            }

            // Valida se o que o front enviou bate com o YAML (square/banner)
            $this->getImageProportionType((int)$cropData['width'], (int)$cropData['height']);

            $userDir = $this->getImageDir();
            $newFilename = uniqid($prefix) . '.' . $file->guessExtension();
            $finalFilePath = $userDir . $newFilename;

            $file->move($userDir, $newFilename);

            try {
                $resize = new ResizeImage($finalFilePath);
                $points = [
                    $cropData['topLeftX'],
                    $cropData['topLeftY'],
                    $cropData['bottomRightX'],
                    $cropData['bottomRightY']
                ];
                
                $resize->cropImageByPointsOnZoom($points, $cropData['zoom'], $cropData['width'], $cropData['height']);
                $resize->saveImage($finalFilePath);

                return $userId . self::IMAGE_DIRECTORY . $newFilename;

            } catch (\Exception $e) {
                if (file_exists($finalFilePath)) unlink($finalFilePath);
                throw new \RuntimeException("Erro ao processar imagem de categoria: " . $e->getMessage());
            }

        } catch (\Exception $e) {
            $this->logger->error("Erro no upload de categoria: " . $e->getMessage());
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