<?php

namespace App\Bundles\PluginsBundle\File\Booking\Item;

use App\Bundles\PluginsBundle\Plugin\BookingPlugin;
use App\Bundles\Workspace\AppBusinessBundle\Enum\LogoType;
use App\Context\UserContext;
use App\Core\Storage\AbstractUploadManager;
use App\Core\Storage\ResizeImage;
use App\Core\Storage\UserStorageInterface;
use phpDocumentor\Reflection\DocBlock\Tags\Throws;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Psr\Log\LoggerInterface;

/**
 * Gerencia a manipulação de arquivos de imagem de items do plugin Booking.
 */
final class ImageManager extends AbstractUploadManager implements UserStorageInterface
{
    private array $imageSquare;
    private array $imageRectangle;
    private BookingPlugin $plugin;

    public function __construct(
        string $baseUploadsDir,
        string $baseInternalFilesDir,
        ImageConfiguration $imageConfig,
        BookingPlugin $plugin,
        UserContext $userContext,
        Filesystem $filesystem,
        LoggerInterface $logger
    ) {
        parent::__construct($baseUploadsDir, $baseInternalFilesDir, $userContext, $filesystem, $logger);
        $this->imageSquare = $imageConfig->getSquare();
        $this->imageRectangle = $imageConfig->getRectangle();
        $this->plugin = $plugin;
    }

    // Obter tipo de proporção para height e width de imagem
    public function getImageProportionType(int $width, int $height): LogoType {
        if ($width === $height && $this->imageSquare['width'] === $width && $this->imageSquare['height'] === $height) {
            return LogoType::SQUARE;
        } elseif ($width > $height && $this->imageRectangle['width'] === $width && $this->imageRectangle['height'] === $height) {
            return LogoType::RECTANGLE;
        }
        $this->logger->warning("Dimensões de image não permitidas", [
            'width' => $width,
            'height' => $height,
            'allowedSquareData' => $this->imageSquare,
            'allowedRectangleData' => $this->imageRectangle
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
            $userId = $this->userContext->getUser()->getId();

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
                $dir = $this->plugin->getDataPath(BookingPlugin::DATA_TYPE_IMAGE);
                return $userId . '/' . $dir . $newFilename;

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
        $imagePath = sprintf('%s/%s', $this->getUserUploadsDir(), $this->plugin->getDataPath(BookingPlugin::DATA_TYPE_IMAGE));
        $this->ensureDirectoryExists($imagePath);
        return $imagePath;
    }

}