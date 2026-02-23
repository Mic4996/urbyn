<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Core\Controller\Platform\Traits\MediaHandlerTrait;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Bundles\Workspace\Commercial\File\Cover\CoverManager;
use App\Bundles\Workspace\Commercial\Form\AboutType;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/about', name: 'about.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class AboutController extends AbstractController
{
    use WorkspaceGuards;
    use MediaHandlerTrait;
    use HttpResponderTrait;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('', name: 'index')]
    public function index(Request $request, CoverManager $coverManager): Response
    {
        /**
         * @var CommercialAccount $profile
         */
        $profile = $this->workspace($this->wsProvider, $this->subProvider);

        $form = $this->createForm(AboutType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    // Gerenciar Imagem de Capa
                    $file = $form->get('coverFile')->getData();
                    $shouldDelete = $form->get('delete_cover')->getData();

                    if ($file) {
                        // Se enviou uma nova, deletamos a antiga fisicamente antes
                        if ($profile->getCoverPath()) {
                            $coverManager->deleteFile($profile->getCoverPath());
                        }

                        $cropData = $this->extractCropData($request);
                        $path = $coverManager->saveCover($file, $cropData);
                        $profile->setCoverPath($path);
                    } elseif ($shouldDelete) {
                        $coverManager->deleteFile($profile->getCoverPath());
                        $profile->setCoverPath(null);
                    }

                    $this->em->flush();
                    
                    $this->addFlash(Toast::SUCCESS, 'Informações atualizadas com sucesso!');
                    return $this->redirectToRoute('wpc.about.index');

                } catch (\Exception $e) {
                    $this->logger->error("Erro no processamento do Perfil: " . $e->getMessage());
                    $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao salvar os dados.');
                }
            } else {
                $this->addFlash(Toast::ERROR, $this->getFirstFormError($form) ?? 'Verifique os dados informados.');
            }
        }

        return $this->render('@wpc/about.html.twig', [
            'form' => $form->createView(),
            'profile' => $profile
        ]);
    }
}