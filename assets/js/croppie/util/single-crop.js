   /**
     * @fileoverview Individual image cropping modal functionality
     * 
     * This script initializes and handles a modal for cropping images using the Croppie library.
     * 
     * Example usage:
     * 
     * HTML:
     * <div class="singleCrop">
     *   <div class="modalSingleCrop">
     *     <div class="modal-body">
     *       <div class="upload-demo"></div>
     *       <input id="cropExit" type="button" value="Exit">
     *       <input id="cropSave" type="button" value="Save">
     *       <div id="uploadAlert" class="alert"></div>
     *       <button class="locateFile">Upload File</button>
     *       <div id="viewportList">
     *         <div class="viewport active" data-viewport='{"width":100,"height":100}'></div>
     *       </div>
     *       <input id="zoomRange" type="range">
     *       <div id="upload-demo"></div>
     *     </div>
     *   </div>
     *   <div class="fieldCrop">
     *     <input class="fileUpload" type="file">
     *     <img class="fileUploadPreview">
     *   </div>
     * </div>
     * 
     * JavaScript:
     * <script src="path/to/jquery.js"></script>
     * <script src="path/to/croppie.js"></script>
     * <script src="path/to/thisScript.js"></script>
     */

    // Chama a função no carregamento inicial da página.
    //document.addEventListener('DOMContentLoaded', singleCrop);

    // Chama a função em cada navegação do Turbo.
    // Isso garante que o listener seja reanexado ao novo DOM.
    document.addEventListener('turbo:load', singleCrop);

   function singleCrop() {
    // Exibir erro no console
    function displayError(message) {
        console.error(message);
    }
	function createStringId(string){
		string = string.replace(/\.[^/.]+$/, "").trim();
        string = string.toLowerCase()
                 .replace(/[^a-z0-9_\s-]/g, '')   // Remove caracteres que não são alfanuméricos, underscore, espaços ou hifens
                 .replace(/[\s-]+/g, ' ')         // Substitui múltiplos espaços ou hifens por um único espaço
                 .replace(/[\s_]/g, '_');         // Substitui espaços e underscores por underscores
        return string;
	}
    if ($(".singleCrop").length) {
        const $singleCrop = $(".singleCrop");

        $singleCrop.each(function() {
            const $this = $(this);

            const $modal = $(".modalCrop", $this);
            const $modalBody = $(".modal-body", $modal);
            const $cropReady = $(".upload-demo", $modal);
            const $modalBtnCropExit = $("#cropExit", $modal);
            const $modalBtnCropSave = $("#cropSave", $modal);
            const $modalAlert = $("#uploadAlert", $modal);
            const $modalLocateFile = $(".locateFile", $modal);
            const $modalViewportList = $("#viewportList", $modal);
            const $modalZoomRange = $("#zoomRange", $modal);
            const $croppieContainer = $("#upload-demo", $modal);

            const $fieldCrop = $(".fieldCrop", $this);
            const $fileUpload = $(".fileUpload", $fieldCrop);
            const $fileUploadPreview = $(".fileUploadPreview", $fieldCrop);

            if (!$fieldCrop.length || !$fileUpload.length || !$fileUploadPreview.length) {
                displayError('Erro: e necessário definir os elementos .fieldCrop, .fileUpload e .fileUploadPreview.');
                return;
            }

            const cropOptions = $croppieContainer.data('crop-options');
            if (!cropOptions) {
                displayError('Erro: crop-options não está definido.');
                return;
            }

            const {
                maxFiles, 
                maxFileSize, 
                maxFileSizeText, 
                fileType, 
                viewPortDefault
            } = cropOptions;

            const zoomConfig = { min: 0.1, max: 1.5, step: 0.01 };

            let viewPort = $('.active', $modalViewportList);
            let viewPortSizes = viewPort.data('viewport') || viewPortDefault;

            if (!viewPortSizes) {
                displayError('Erro: viewPortDefault ou viewPortSizes não está definido.');
                return;
            }

            let cropScale = 1, fileName, loadedFile;

            function modalAlert(message, type = 'alert-secondary') {
                $modalAlert.addClass(type).text(message).show();
            }

            function closeModal() {
                document.getElementById('crop-image-modal').close();
            }

            if (typeof Croppie !== 'undefined') {

                function resetPreview() {
                    $modalAlert.hide();
                    $cropReady.removeClass('ready');
                }

                function calculateScale(boundaryWidth, boundaryHeight) {
                    const bodyWidth = $modalBody.width() - boundaryWidth;
                    const bodyHeight = $modalBody.height() - boundaryHeight;

                    return Math.min(
                        bodyHeight / viewPortSizes.height,
                        bodyWidth / viewPortSizes.width,
                        1
                    );
                }

                function initializeCrop(__viewPort = {}) {
                    if (!$.isEmptyObject(__viewPort)) {
                        viewPortSizes = __viewPort;
                    }

                    cropScale = calculateScale(10, 10);
                    $croppieContainer.croppie('destroy');

                    $croppieContainer.croppie({
                        viewport: {
                            width: viewPortSizes.width * cropScale,
                            height: viewPortSizes.height * cropScale,
                            type: 'square'
                        },
                        boundary: {
                            width: (viewPortSizes.width + 10) * cropScale,
                            height: (viewPortSizes.height + 10) * cropScale
                        },
                        enableResize: false,
                        showZoomer: false,
                        enableZoom: true
                    });
                }

                $modalZoomRange.attr(zoomConfig);

                $croppieContainer.on('update.croppie', function (ev, data) {
                    $modalZoomRange.val(data.zoom).attr('aria-valuenow', data.zoom);
                });

                $modalZoomRange.on('input', function() {
                    const zoomValue = parseFloat($(this).val());
                    $croppieContainer.croppie('setZoom', zoomValue);
                    $modalZoomRange.attr('aria-valuenow', zoomValue);
                });

                initializeCrop();

                $('.viewport', $modalViewportList).on('click', function () {
                    $('.viewport', $modalViewportList).removeClass('active');
                    $(this).addClass('active');

                    // Atualiza ícones de checkmark
                    $('.viewport .checkmark', $modalViewportList).hide();
                    $('.checkmark', this).show();

                    // Aplica novo viewport
                    viewPortSizes = $(this).data('viewport');
                    initializeCrop(viewPortSizes);

                    // Verificar se ja e possivel usar o croppie
                    if (loadedFile) {
                        $croppieContainer.croppie('bind', { url: loadedFile });
                    }
                });

                $modalBtnCropExit.on('click', function () {
                    resetPreview();
                    closeModal();
                });

                function saveCrop() {
                    const cropData = $croppieContainer.croppie('get');

                    const cropAttributes = [
                        { name: 'topLeftX', value: cropData.points[0] },
                        { name: 'topLeftY', value: cropData.points[1] },
                        { name: 'bottomRightX', value: cropData.points[2] },
                        { name: 'bottomRightY', value: cropData.points[3] },
                        { name: 'zoom', value: cropData.zoom },
                        { name: 'width', value: viewPortSizes.width },
                        { name: 'height', value: viewPortSizes.height }
                    ];

                    cropAttributes.forEach(attr => {
                        if (!$fieldCrop.find(`[name='${attr.name}']`).length) {
                            $fieldCrop.append(`<input class="fieldResult" type="hidden" name="${attr.name}" value="${attr.value}">`);
                        }
                    });
                }

                $modalBtnCropSave.on('click', function () {
                    // Verificar se deu certo , caso nao retornar imediatamente
                    if (!$cropReady.hasClass('ready')) {
                        modalAlert("Por favor, selecione e carregue uma imagem antes de salvar.");
                        return;
                    }
                    
                    $croppieContainer.croppie('result', {
                        type: 'canvas',
                        size: { width: viewPortSizes.width, height: viewPortSizes.height }
                    }).then(function (resp) {
                        if (resp !== "data:," && $fileUpload.val()) {
                            $('.crop-button-action').prop('disabled', true);

                            $fileUploadPreview.attr({
                                src: resp,
                                width: viewPortSizes.width * cropScale,
                                height: viewPortSizes.height * cropScale
                            });

                            // Alterar proporção de visualização
                            $fileUploadPreview.attr('data-proportion', viewPortSizes.proportion_name);
                            $fileUploadPreview.attr('data-proportion-size', viewPortSizes.width + 'x' + viewPortSizes.height);

                            saveCrop();
                            resetPreview();
                            closeModal();
                        } else {
                            resetPreview();
                            modalAlert("Houve um problema ao salvar. Por favor, tente novamente.");
                        }
                    });
                });

                function locateImage() {
                    initializeCrop();

                    function readFile(input) {
                        if (input.files && input.files[0]) {
                            const reader = new FileReader();
                            reader.onload = function (event) {
                                fileName = createStringId(input.files[0].name);

                                if (maxFiles === 1) {
                                    const image = new Image();
                                    image.src = event.target.result;
                                    image.onload = function () {
                                        if (this.width >= viewPortSizes.width && this.height >= viewPortSizes.height) {
                                            if (input.files[0].size <= maxFileSize) {
                                                $cropReady.addClass('ready');
                                                loadedFile = event.target.result;
                                                $modalAlert.hide();

                                                $croppieContainer.croppie('bind', { url: loadedFile })
                                                .then(function () {
                                                    $modalBtnCropSave.prop('disabled', false);
                                                    $('.crop-button-action').prop('disabled', false);
                                                })
                                                .catch(function (error) {
                                                    resetPreview();
                                                    modalAlert("Houve um problema ao carregar a imagem. Tente novamente.");
                                                });
                                            } else {
                                                resetPreview();
                                                modalAlert(`A imagem deve ter no máximo ${maxFileSizeText} para ser editada.`);
                                            }
                                        } else {
                                            resetPreview();
                                            modalAlert(`A imagem deve ter pelo menos ${viewPortSizes.width} x ${viewPortSizes.height} pixels para ser editada.`);
                                        }
                                    };
                                } else {
                                    resetPreview();
                                    modalAlert(`Só é possível adicionar no máximo ${maxFiles} imagem(ns).`);
                                }
                            };
                            reader.readAsDataURL(input.files[0]);
                        } else {
                            displayError('Erro: Desculpe, seu navegador não suporta a API FileReader');
                            return;
                        }
                    }

                    $fileUpload.on('change', function () {
                        readFile(this);
                    });

                    $fileUpload.click();
                }

                $modalLocateFile.on('click', function () {
                    resetPreview();
                    $(".fieldResult", $fieldCrop).remove();
                    $fileUpload.val('');
                    locateImage();
                });

            } else {
                displayError('Erro: Croppie não está carregado.');
                return;
            }
        });
    }
   };