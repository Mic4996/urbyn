<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Entity\Workspace\SlugChangeHistory;
use App\Bundles\Core\Form\Workspace\SlugFormType;
use App\Bundles\Core\Service\Workspace\SlugService;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/slug', name: 'slug.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class SlugController extends AbstractController
{
    use WorkspaceGuards;
    use HttpResponderTrait;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly SlugService $slugService,
        private readonly LoggerInterface $logger
    ) {}

    #[Route(name: "index", methods: ["GET"])]
    public function index(Request $request): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $form = $this->createForm(SlugFormType::class, $profile);

        $lastSlugChange = $this->slugService->getLastChange($profile);
        $result = $this->slugService->getPaginatedChanges($profile, $request);

        return $this->render('@wpc/slug.html.twig', [
            'form' => $form->createView(),
            'lastSlugChange' => $lastSlugChange,
            'changes' => $result['changes'],
            'pagination' => $result['pagination'],
        ]);
    }
    
    /**
     * Processa a submissão do formulário para atualizar o handle.
     */
    #[Route("/update", name: "update", methods: ["POST"])]
    public function update(Request $request, EntityManagerInterface $em): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $form = $this->createForm(SlugFormType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted()){
            if ($form->isValid() && $this->slugService->isValid($form->get('slug')->getData())) {
                $slug = $form->get('slug')->getData();
                $change = new SlugChangeHistory(
                    $profile,
                    $slug
                );
                $em->persist($change);
                $em->flush();
                $this->addFlash(Toast::SUCCESS, "Alterações salvas com sucesso.");
            } else {
                $errorMessage = $this->getFirstFormError($form);
                $this->addFlash(Toast::ERROR, $errorMessage ?? "Algo deu errado, não foi possível salvar as alterações.");
            }
        }
        return $this->redirectToRoute('wpc.slug.index');
    }
    
}
