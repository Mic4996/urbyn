<?php

namespace App\Bundles\Workspace\Commercial\File\Logo;

use App\Bundles\Core\Config\AppConfig;
use App\Bundles\Workspace\Commercial\Config\LogoConfig;
use App\Bundles\Core\Enum\Platform\MediaFormat;
use App\Core\Storage\AbstractUploadManager;
use App\Core\Storage\ResizeImage;
use App\Provider\UserProvider;
use phpDocumentor\Reflection\DocBlock\Tags\Throws;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Psr\Log\LoggerInterface;

/**
 * Gerencia a manipulação de arquivos de logo de perfis comerciais.
 */
final class LogoManager extends AbstractUploadManager
{
    private const LOGO_DIRECTORY = 'logos';
    
    public function __construct(
        AppConfig $appConfig,
        private LogoConfig $logoConfig,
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
            $config = $this->logoConfig->getProportionData($type->value);
            if ($config && $config['width'] === $width && $config['height'] === $height) {
                return $type;
            }
        }

        $this->logger->warning("Dimensões de logo não permitidas", [
            'width' => $width,
            'height' => $height,
            'checked_proportions' => array_keys($this->logoConfig->getViewports('')) // debug
        ]);

        throw new \InvalidArgumentException("As dimensões da imagem não são permitidas.");
    }

    /**
     * Salva, corta e redimensiona uma logo enviada usando a classe ResizeImage.
     *
     * @param UploadedFile $file O arquivo enviado
     * @param array $cropData Dados de corte (topLeftX, topLeftY, bottomRightX, bottomRightY, zoom)
     * @return string Caminho relativo da logo salva (ex: userId/logos/filename)
     *
     * @throws \InvalidArgumentException Se os dados de corte forem inválidos
     * @throws \RuntimeException Se ocorrer erro ao processar ou mover a imagem
     */
    public function saveCroppedLogo(UploadedFile $file, array $cropData): string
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

            // Validar dimensões da logo
            $this->getImageProportionType($cropData['width'] ??= 0, $cropData['height'] ??= 0);

            $this->logger->info("Iniciando processamento da logo para usuário {userId}", ['userId' => $userId]);

            // Diretório final: /public/uploads/{userId}/logos
            $userDir = $this->getLogoDir();

            // Gera nome único
            $newFilename = uniqid('logo_') . '.' . $file->guessExtension();
            $finalFilePath = $userDir . '/' . $newFilename;

            // Move o arquivo temporário
            try {
                $file->move($userDir, $newFilename);
            } catch (\Exception $e) {
                throw new \RuntimeException("Erro ao mover a logo: " . $e->getMessage());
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
                return $userId . '/' . self::LOGO_DIRECTORY . '/' . $newFilename;

            } catch (\Exception $e) {
                if (file_exists($finalFilePath)) {
                    unlink($finalFilePath);
                }
                throw new \RuntimeException("Erro ao processar a imagem da logo: " . $e->getMessage());
            }

        } catch (\Exception $e) {
            $this->logger->error("Erro ao salvar logo: {message}", [
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    private function getLogoDir(): string
    {
        $logoPath = sprintf('%s/%s', $this->getUserUploadsDir(), self::LOGO_DIRECTORY);
        $this->ensureDirectoryExists($logoPath);
        return $logoPath;
    }

    public function deleteLogo(?string $filePath): void
    {
        if (!$filePath) {
            return;
        }

        $filePath = ltrim($filePath, '/');
        // Reconstrói o caminho absoluto a partir do caminho salvo no banco
        $fullPath = $this->appConfig->getUploadsDir() . '/' . $filePath;

        if (!$this->filesystem->exists($fullPath)) {
            $this->logger->warning(sprintf('Logo não encontrada para exclusão: %s', $fullPath));
            return;
        }

        $this->filesystem->remove($fullPath);
    }

}