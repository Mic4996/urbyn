<?php

namespace App\Bundles\Workspace\Commercial\File\Cover;

use App\Bundles\Workspace\Commercial\Config\CoverConfig;
use App\Core\Storage\AbstractUploadManager;
use App\Core\Storage\ResizeImage;
use App\Provider\UserProvider;
use App\Bundles\Core\Config\AppConfig;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Psr\Log\LoggerInterface;

/**
 * Gerencia a foto de capa (cover) dos perfis comerciais.
 */
final class CoverManager extends AbstractUploadManager
{
    private const COVER_DIRECTORY = 'covers';

    public function __construct(
        AppConfig $appConfig,
        private readonly CoverConfig $coverConfig,
        UserProvider $userProvider,
        Filesystem $filesystem,
        LoggerInterface $logger
    ) {
        parent::__construct($appConfig, $userProvider, $filesystem, $logger);
    }

    public function saveCover(UploadedFile $file, array $cropData): string
    {
        $userId = $this->userProvider->getUser()->getId();
        $userDir = sprintf('%s/%s', $this->getUserUploadsDir(), self::COVER_DIRECTORY);
        $this->ensureDirectoryExists($userDir);

        $newFilename = uniqid('cover_') . '.' . $file->guessExtension();
        $finalPath = $userDir . '/' . $newFilename;

        try {
            $file->move($userDir, $newFilename);

            // Processamento de Crop (usando a proporção de banner do YAML)
            $resize = new ResizeImage($finalPath);
            $points = [
                $cropData['topLeftX'],
                $cropData['topLeftY'],
                $cropData['bottomRightX'],
                $cropData['bottomRightY']
            ];
            
            // Puxa as dimensões do banner configuradas no CoverConfig
            $bannerDim = $this->coverConfig->getProportionData('banner');
            
            $resize->cropImageByPointsOnZoom($points, $cropData['zoom'], $bannerDim['width'], $bannerDim['height']);
            $resize->saveImage($finalPath);

            return $userId . '/' . self::COVER_DIRECTORY . '/' . $newFilename;

        } catch (\Exception $e) {
            if (file_exists($finalPath)) unlink($finalPath);
            $this->logger->error("Erro ao salvar capa: " . $e->getMessage());
            throw $e;
        }
    }
}