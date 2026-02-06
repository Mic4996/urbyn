<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Form\Workspace\ContactFormType;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/contact', name: 'contact.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class ContactController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $form = $this->createForm(ContactFormType::class, $profile->getContact());

        return $this->render('@wpc/contact.html.twig', [
            'form' => $form->createView()
        ]);
    }
}