<?php

namespace App\Core\Storage;

use Exception;
use Imagine\Gd\Imagine;

class ResizeImage
  {
      // *** Class variables
      private $image;
      //private $width;
      //private $height;
      private $imageResized;
      private $imageExtension;
      //private $cropPoints;
      //private $cropZoom;

      function __construct($fileName)
      {
          // *** Open up the file
          $this->image = $this->openImage($fileName);
          if (!$this->image) {
              // Tratamento de erro ao abrir a imagem
              //throw new Exception("Erro ao abrir a imagem: $fileName");
              throw new Exception("Erro ao abrir a imagem: ". strtolower(strrchr($fileName, '.')));
          }
          // *** Get width and height
          //$this->width  = imagesx($this->image);
          //$this->height = imagesy($this->image);
      }

      ## --------------------------------------------------------

      private function convertAndLoadImage($file)
      {
          // Tenta carregar a imagem diretamente como JPEG
          $img = @imagecreatefromjpeg($file);

          if (!$img) {

              // Instancia o objeto Imagine
              $imagine = new Imagine();

              try {
                  // Abre o arquivo de imagem usando o Imagine
                  $image = $imagine->open($file);

                  // Define o caminho de saída e o novo formato desejado (PNG)
                  $outputFilePath = $file;

                  // Salva a imagem convertida para o novo formato (PNG)
                  $image->save($outputFilePath, ['format' => 'png']);

                  // Carrega a imagem convertida como PNG usando GD
                  $img = @imagecreatefrompng($outputFilePath);

                  // Exclui o arquivo temporário da conversão
                  //unlink($outputFilePath);

                  return $img;
              } catch (Exception $e) {
                  // Tratamento de erro em caso de falha na conversão
                  error_log("Erro ao converter imagem: " . $e->getMessage());
                  return false;
              }
          }
          return $img;
      }

	  
      private function openImage($file)
      {
          // *** Get extension
		  $this->imageExtension = strtolower(strrchr($file, '.'));

		  $img = '';
          switch($this->imageExtension)
          {
              case '.jpg':
              case '.jpeg':
                  //$img = @imagecreatefromjpeg($file);
				  $img = $this->convertAndLoadImage($file);
                  break;
              case '.gif':
                  $img = @imagecreatefromgif($file);
                  break;
              case '.png':
                  $img = @imagecreatefrompng($file);
                  break;
              default:
                  $img = false;
                  break;
          }
          if (!$img) {
              // Tratamento de erro ao carregar a imagem
              return false; // Retorna falso se a imagem não puder ser carregada
          }
          // Rotate if necessary
          $img = $this->adjustRotation($file, $img);

          return $img;
      }

      ## --------------------------------------------------------

      private function adjustRotation($file, $img)
      {
          // *** Get exif data
          $exif = @exif_read_data($file);
		  if($exif !== false){
			  
              if(!empty($exif['Orientation']) && in_array($exif['Orientation'], [2, 3, 4, 5, 6, 7, 8])) {
                  if (in_array($exif['Orientation'], [3, 4])) {
                      $img = imagerotate($img, 180, 0);
                  }
                  if (in_array($exif['Orientation'], [5, 6])) {
                      $img = imagerotate($img, -90, 0);
                  }
                  if (in_array($exif['Orientation'], [7, 8])) {
                      $img = imagerotate($img, 90, 0);
                  }
                  if (in_array($exif['Orientation'], [2, 5, 7, 4])) {
                      imageflip($img, IMG_FLIP_HORIZONTAL);
                  }
              } 
		  }
          return $img;
      }

    public function cropImageByPointsOnZoom($points, $zoom, $maxX, $maxY): void
    {
        if (empty($points) || empty($zoom)) {
            return;
        }

        [$topLeftX, $topLeftY, $bottomRightX, $bottomRightY] = $points;

        $width = $bottomRightX - $topLeftX;
        $height = $bottomRightY - $topLeftY;

        $minZoom = $zoom;
        $maxZoom = 200;

        $_X = ($width / $maxX) * 100;
        $_Y = ($height / $maxY) * 100;

        $_K = min($_X, $_Y);
        $_K = max(min($_K, 10000 / $minZoom), 10000 / $maxZoom);

        $newX = round(($width / $_K) * 100);
        $newY = round(($height / $_K) * 100);

        // Cria imagem final com fundo branco
        $this->imageResized = imagecreatetruecolor($maxX, $maxY);
        $background = imagecolorallocate($this->imageResized, 255, 255, 255); // fundo branco
        imagefill($this->imageResized, 0, 0, $background);

        // Cria imagem temporária redimensionada
        $resizedImage = imagecreatetruecolor($newX, $newY);
        $resizedBg = imagecolorallocate($resizedImage, 255, 255, 255);
        imagefill($resizedImage, 0, 0, $resizedBg);

        // Ajusta proporção
        $ratio_orig = $newX / $newY;
        if ($width / $height > $ratio_orig) {
            $width = round($height * $ratio_orig);
        } else {
            $height = round($width / $ratio_orig);
        }

        // Recorta a imagem original para a nova imagem temporária
        imagecopyresampled(
            $resizedImage,
            $this->image,
            0,
            0,
            $topLeftX,
            $topLeftY,
            $newX,
            $newY,
            $width,
            $height
        );

        // Aplica filtro de nitidez
        $matrix = [
            [-1, -1, -1],
            [-1, 18, -1],
            [-1, -1, -1],
        ];
        $divisor = array_sum(array_map('array_sum', $matrix));
        imageconvolution($resizedImage, $matrix, $divisor, 0);

        // Copia imagem temporária para a imagem final no tamanho desejado
        imagecopyresampled(
            $this->imageResized,
            $resizedImage,
            0,
            0,
            0,
            0,
            $maxX,
            $maxY,
            $newX,
            $newY
        );
    }


/*       public function cropImageByPointsOnZoom($points, $zoom, $maxX, $maxY) 
        {
            if (!empty($points) && !empty($zoom)) 
            {
                $topLeftX = $points[0];
                $topLeftY = $points[1];
                $bottomRightX = $points[2];
                $bottomRightY = $points[3];

                $width = $bottomRightX - $topLeftX;
                $height = $bottomRightY - $topLeftY;

                $minZoom = $zoom;
                $maxZoom = 200;

                $_X = ($width / $maxX) * 100;
                $_Y = ($height / $maxY) * 100;

                if (100 - $_X < 100 - $_Y) {
                $_K = $_X;
                } else {
                $_K = $_Y;
                }

                if ($_K > 10000 / $minZoom) {
                $_K = 10000 / $minZoom;
                }
                if ($_K < 10000 / $maxZoom) {
                $_K = 10000 / $maxZoom;
                }

                $newX = round(($width / $_K) * 100);
                $newY = round(($height / $_K) * 100);

                $this->imageResized = imagecreatetruecolor($maxX, $maxY);

                if ($this->imageExtension == '.png') {
                // Create a transparent background for PNG images
                $background = imagecolorallocatealpha($this->imageResized, 0, 0, 0, 127);
                imagefill($this->imageResized, 0, 0, $background);
                imagesavealpha($this->imageResized, true);
                }

                $ratio_orig = $newX / $newY;

                if ($width / $height > $ratio_orig) {
                $width = round($height * $ratio_orig);
                } else {
                $height = round($width / $ratio_orig);
                }

                // Resize the image with GD library
                $resizedImage = imagecreatetruecolor($newX, $newY);
                imagecopyresampled($resizedImage, $this->image, 0, 0, $topLeftX, $topLeftY, $newX, $newY, $width, $height);
                
                $matrix = array(
                    array(-1, -1, -1),
                    array(-1, 18, -1),
                    array(-1, -1, -1),
                );
                $divisor = array_sum(array_map('array_sum', $matrix));
                $offset = 0;

                // Aplique o filtro de nitidez usando a matriz de convolução
                imageconvolution($resizedImage, $matrix, $divisor, $offset);

                // Copy the resized image to the output image
                imagecopy($this->imageResized, $resizedImage, 0, 0, 0, 0, $maxX, $maxY);
            }
        } */


      ## --------------------------------------------------------
	 /*  public function cropImageByPoints($cropPoints = [])
	  {
		  if(!empty($cropPoints))
		  {
			  if(isset($cropPoints["topLeftX"], $cropPoints["topLeftY"],
					   $cropPoints["bottomRightX"], $cropPoints["bottomRightY"]))
			  {
                  $topLeftX = $cropPoints["topLeftX"];
                  $topLeftY = $cropPoints["topLeftY"];
                  $bottomRightX = $cropPoints["bottomRightX"];
                  $bottomRightY = $cropPoints["bottomRightY"];
				  
                  $width  = $bottomRightX - $topLeftX;
                  $height = $bottomRightY - $topLeftY;
				  
				  $this->imageResized = imagecreatetruecolor($width, $height);
                  imagealphablending($this->imageResized, false);
                  imagesavealpha($this->imageResized, true);
				  
				  imagecopy($this->imageResized, $this->image, 0, 0, $topLeftX, $topLeftY, $width, $height);
				  
				  $this->image = $this->imageResized;
				  $this->width = $width;
				  $this->height = $height;
				  $this->resizeImage($width, $height);
			  }

		  }
		  //return(false);		  
		  
	  } */
	  
      ## --------------------------------------------------------

/*       public function resizeImage($newWidth, $newHeight, $option="auto")
      {
          // *** Get optimal width and height - based on $option
          $optionArray = $this->getDimensions($newWidth, $newHeight, $option);

          $optimalWidth  = $optionArray['optimalWidth'];
          $optimalHeight = $optionArray['optimalHeight'];

          // *** Resample - create image canvas of x, y size
          $this->imageResized = imagecreatetruecolor($optimalWidth, $optimalHeight);
          imagecopyresampled($this->imageResized, $this->image, 0, 0, 0, 0, $optimalWidth, $optimalHeight, $this->width, $this->height);


          // *** if option is 'crop', then crop too
          if ($option == 'crop') {
              $this->crop($optimalWidth, $optimalHeight, $newWidth, $newHeight);
          }
      } */

      ## --------------------------------------------------------

/*       private function getDimensions($newWidth, $newHeight, $option)
      {

         switch ($option)
          {
              case 'exact':
                  $optimalWidth = $newWidth;
                  $optimalHeight= $newHeight;
                  break;
              case 'portrait':
                  $optimalWidth = $this->getSizeByFixedHeight($newHeight);
                  $optimalHeight= $newHeight;
                  break;
              case 'landscape':
                  $optimalWidth = $newWidth;
                  $optimalHeight= $this->getSizeByFixedWidth($newWidth);
                  break;
              case 'auto':
                  $optionArray = $this->getSizeByAuto($newWidth, $newHeight);
                  $optimalWidth = $optionArray['optimalWidth'];
                  $optimalHeight = $optionArray['optimalHeight'];
                  break;
              case 'crop':
                  $optionArray = $this->getOptimalCrop($newWidth, $newHeight);
                  $optimalWidth = $optionArray['optimalWidth'];
                  $optimalHeight = $optionArray['optimalHeight'];
                  break;
          }
          return array('optimalWidth' => $optimalWidth, 'optimalHeight' => $optimalHeight);
      } */

      ## --------------------------------------------------------

/*       private function getSizeByFixedHeight($newHeight)
      {
          $ratio = $this->width / $this->height;
          $newWidth = $newHeight * $ratio;
          return $newWidth;
      }

      private function getSizeByFixedWidth($newWidth)
      {
          $ratio = $this->height / $this->width;
          $newHeight = $newWidth * $ratio;
          return $newHeight;
      }
 */
     /*  private function getSizeByAuto($newWidth, $newHeight)
      {
          if ($this->height < $this->width)
          // *** Image to be resized is wider (landscape)
          {
              $optimalWidth = $newWidth;
              $optimalHeight= $this->getSizeByFixedWidth($newWidth);
          }
          elseif ($this->height > $this->width)
          // *** Image to be resized is taller (portrait)
          {
              $optimalWidth = $this->getSizeByFixedHeight($newHeight);
              $optimalHeight= $newHeight;
          }
          else
          // *** Image to be resizerd is a square
          {
              if ($newHeight < $newWidth) {
                  $optimalWidth = $newWidth;
                  $optimalHeight= $this->getSizeByFixedWidth($newWidth);
              } else if ($newHeight > $newWidth) {
                  $optimalWidth = $this->getSizeByFixedHeight($newHeight);
                  $optimalHeight= $newHeight;
              } else {
                  // *** Sqaure being resized to a square
                  $optimalWidth = $newWidth;
                  $optimalHeight= $newHeight;
              }
          }

          return array('optimalWidth' => $optimalWidth, 'optimalHeight' => $optimalHeight);
      } */

      ## --------------------------------------------------------

/*       private function getOptimalCrop($newWidth, $newHeight)
      {

          $heightRatio = $this->height / $newHeight;
          $widthRatio  = $this->width /  $newWidth;

          if ($heightRatio < $widthRatio) {
              $optimalRatio = $heightRatio;
          } else {
              $optimalRatio = $widthRatio;
          }

          $optimalHeight = $this->height / $optimalRatio;
          $optimalWidth  = $this->width  / $optimalRatio;

          return array('optimalWidth' => $optimalWidth, 'optimalHeight' => $optimalHeight);
      } */

      ## --------------------------------------------------------

/*       private function crop($optimalWidth, $optimalHeight, $newWidth, $newHeight)
      {
          // *** Find center - this will be used for the crop
          $cropStartX = ( $optimalWidth / 2) - ( $newWidth / 2 ); // horizontal
          //$cropStartY = ( $optimalHeight / 2) - ( $newHeight / 2 ); // vertical center
          $cropStartY = ( $optimalHeight / 4) - ( $newHeight / 4 ); // vertical top 
		  
          $crop = $this->imageResized;
          //imagedestroy($this->imageResized);

          // *** Now crop from center to exact requested size
          $this->imageResized = imagecreatetruecolor($newWidth , $newHeight);
          imagecopyresampled($this->imageResized, $crop , 0, 0, $cropStartX, $cropStartY, $newWidth, $newHeight , $newWidth, $newHeight);
     
	  }
 */
      ## --------------------------------------------------------

      /*
       * ->showImage($imageQuality="100")
       * 
       * August 2012, Leonel Rocha (@leonelsr)
       * 
       */
    /*   public function showImage($imageQuality="100")
      {
          header('Content-Type: image/jpeg');
          imagejpeg($this->imageResized, NULL, $imageQuality);
          imagedestroy($this->imageResized);
      } */

      ## --------------------------------------------------------

      public function saveImage($savePath, $imageQuality="100")
      {
          // *** Get extension
          $extension = strrchr($savePath, '.');
          $extension = strtolower($extension);

          switch($extension)
          {
              case '.jpg':
              case '.jpeg':
                  if (imagetypes() & IMG_JPG) {
                      imagejpeg($this->imageResized, $savePath, $imageQuality);
                  }
                  break;

              case '.gif':
                  if (imagetypes() & IMG_GIF) {
                      imagegif($this->imageResized, $savePath);
                  }
                  break;

              case '.png':
                  // *** Scale quality from 0-100 to 0-9
                  $scaleQuality = round(($imageQuality/100) * 9);

                  // *** Invert quality setting as 0 is best, not 9
                  $invertScaleQuality = 9 - $scaleQuality;

                  if (imagetypes() & IMG_PNG) {
                       imagepng($this->imageResized, $savePath, $invertScaleQuality);
                  }
                  break;

              default:
                  // *** No extension - No save.
                  break;
          }

          imagedestroy($this->imageResized);
      }

  }
