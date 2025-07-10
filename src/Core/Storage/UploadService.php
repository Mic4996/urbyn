<?php

namespace App\Core\Storage;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class UploadService
{
    /**
     * Lista de formatos MIME permitidos para upload de arquivos.
     *
     * @example: ['image/jpeg', 'image/png']
     */
    private array|string $allowedMimeTypes;

    /**
     * Tamanho máximo permitido para o arquivo em bytes.
     * 
     * Exemplo: 2MB 
     * @example: 1024 * 1024 * 2
     */
    private int $maxFileSize; 
    private ?int $maxWidth;
    private ?int $maxHeight;
    private ?int $minWidth;
    private ?int $minHeight;

    public function __construct(
        array|string $allowedMimeTypes, 
        int $maxFileSize,
        ?int $maxWidth = null,
        ?int $maxHeight = null,
        ?int $minWidth = null,
        ?int $minHeight = null
        ) {

        $this->allowedMimeTypes = $allowedMimeTypes;
        $this->maxFileSize = $maxFileSize;
        $this->maxWidth = $maxWidth;
        $this->maxHeight = $maxHeight;
        $this->minWidth = $minWidth;
        $this->minHeight = $minHeight;
    }

    /**
     * Verifica se o arquivo é do tipo valido.
     *
     * @param UploadedFile $file
     * @return bool
     */
    private function isAllowedMimeType(UploadedFile $file): bool
    {
        if(is_string($this->allowedMimeTypes)){
            return in_array($file->getMimeType(), explode(', ', $this->allowedMimeTypes));
        }
        return in_array($file->getMimeType(), $this->allowedMimeTypes);
    }

    private function cropAndSave(object $cropData, string $filePath): ?string 
    {
        // Coordenadas de recorte e zoom fornecidos pelo usuário
        $topLeftX = $cropData->topLeftX;
        $topLeftY = $cropData->topLeftY;
        $bottomRightX = $cropData->bottomRightX;
        $bottomRightY = $cropData->bottomRightY;
        $zoom = $cropData->zoom;

        // Largura e altura da imagem final
        $width = $cropData->width;
        $height = $cropData->height;

        // validar os dados de recorte
        if ($topLeftX < 0 || $topLeftY < 0 || $bottomRightX < 0 || $bottomRightY < 0 || $zoom < 0) {
            return 'Dados de recorte inválidos.';
        }
        
        $resizeObj = new ResizeImage($filePath);
        $resizeObj->cropImageByPointsOnZoom(
            [$topLeftX, $topLeftY, $bottomRightX, $bottomRightY], $zoom, $width, $height
        );

        $resizeObj->saveImage($filePath);
        return null;
    }

    /**
     * Faz o upload de uma imagem para o diretório configurado.
     *
     * @param UploadedFile $file
     * @param string $directory Sem barra(/) no final
     * @param object|null $cropData
     * @return object {error: bool, errorMessage: string|null, movedFilePath: string|null, finalName: string|null}
     */
    public function uploadImage(
        UploadedFile $file,
        string $directory,
        ?object $cropData = null
        ): object {

            $object = new \stdClass();
            $object->error = false;
            $object->errorMessage = null;
            $object->movedFilePath = null;
            $object->finalName = null;

            // Verificar se o tipo de arquivo e uma imagem
            if (!$this->isAllowedMimeType($file)) {
                $object->error = true;
                $object->errorMessage = 'Tipo de arquivo não e uma imagem valida.';
                return $object;
            }

            // Verificar o tamanho do arquivo
            if ($file->getSize() > $this->maxFileSize) {
                $object->error = true;
                $object->errorMessage = 'O arquivo excede o tamanho máximo permitido.';
                return $object;
            }

            // Verificar se as dimensões da imagem estão dentro dos limites
            if ($this->maxWidth && $this->maxHeight) {
                $image = getimagesize($file->getPathname());
                $width = $image[0];
                $height = $image[1];

                if ($width > $this->maxWidth || $height > $this->maxHeight) {
                    $object->error = true;
                    $object->errorMessage = 'A imagem excede as dimensões máximas permitidas.';
                    return $object;
                }
            }

            if ($this->minWidth && $this->minHeight) {
                $image = getimagesize($file->getPathname());
                $width = $image[0];
                $height = $image[1];

                if ($width < $this->minWidth || $height < $this->minHeight) {
                    $object->error = true;
                    $object->errorMessage = 'A imagem não atende as dimensões mínimas permitidas.';
                    return $object;
                }
            }

            // Gerar nome único para o arquivo
            $uniqueFileName = uniqid() . '.' . $file->guessExtension();
            $filePath = $directory . DIRECTORY_SEPARATOR . $uniqueFileName;

            // Mover o arquivo para o diretório de destino
            $resultMove = $this->moveFile($file, $directory, $uniqueFileName);
            if($resultMove){
                $object->error = true;
                $object->errorMessage = $resultMove;
                return $object;
            }

            // Como ja foi movido definir para caso seja necessario excluir
            $object->movedFilePath = $filePath;

            // Recortar a imagem
            if ($cropData) {
                $message = $this->cropAndSave($cropData, $filePath);
                if($message){
                    $object->error = true;
                    $object->errorMessage = $message;
                    return $object;
                }
            }

            $object->finalName = $uniqueFileName;
            return $object;
    }

    /**
     * Faz o upload de um arquivo para o diretório configurado.
     *
     * @param UploadedFile $file
     * @param string $directory Sem barra(/) no final
     * @return object
     */
    private function moveFile(UploadedFile $file, string $directory, string $fileName): ?string {
        try {
            // Move o arquivo da pasta temporária para o diretório de destino
            $file->move($directory, $fileName);
        } catch (FileException $e) {
            return 'Erro ao mover o arquivo para o diretório de destino: ' . $e->getMessage();
        }
        return null;
    }

}
