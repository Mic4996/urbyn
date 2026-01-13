<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Form\ContactFormType;
use App\Security\Voter\WorkspaceVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/contact', name: 'contact.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class ContactController extends AbstractController
{
    #[Route(name: 'index', methods: ['GET'])]
    public function index(WorkspaceProfileInterface $profile): Response
    {
        $form = $this->createForm(ContactFormType::class, $profile->getContact());

        return $this->render('@WorkspaceCommercial/contact.html.twig', [
            'form' => $form->createView()
        ]);
    }
}