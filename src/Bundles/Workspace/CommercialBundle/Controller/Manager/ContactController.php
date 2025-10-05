<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\CommercialBundle\Form\ProfileContactFormType;
use App\Bundles\Workspace\CommercialBundle\Service\BusinessProfile\CommercialContactService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/contact', name: 'contact.')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class ContactController extends AbstractController
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe o formulário de dados de contato do perfil comercial.
     *
     * @return Response
     */
    #[Route(name: 'index', methods: ['GET'])]
    public function index(WorkspaceProfileInterface $profile): Response
    {
        $form = $this->getForm($profile);
        return $this->render('@WorkspaceCommercial/contact.html.twig', [
            'form' => $form->createView()
        ]);
    }

    /**
     * Atualiza os dados de contato do perfil comercial.
     *
     * @param Request $request
     * @param CommercialContactService $contactService
     * @return Response
     */
    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(WorkspaceProfileInterface $profile, Request $request, CommercialContactService $contactService): Response
    {

        $form = $this->getForm($profile);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $contactService->saveContact($form, $profile);
                $this->addFlash(Toast::SUCCESS, "Dados de contato salvos com sucesso.");
            } catch(UserFacingException $ufe) {
                $this->addFlash(Toast::ERROR, $ufe->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('Falha ao salvar dados de contato. Erro: ' . $e->getMessage());
                $this->addFlash(Toast::ERROR, "Algo deu errado, não foi possível atualizar os dados de contato.");
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            $errors = $form->getErrors(true);
            $firstError = $errors->current();
            
            $this->addFlash(Toast::ERROR, $firstError->getMessage());
            
            $this->logger->error('Formulário de contato inválido.', ['errors' => $errors]);
        }

        return $this->redirectToRoute('commercial_manager.contact.index', [
            'workspace_profile_id' => $profile->getId()
        ]);
    }

    /**
     * Cria e retorna o formulário de contato.
     *
     * @param WorkspaceProfileInterface $profile
     * @return FormInterface
     */
    private function getForm(WorkspaceProfileInterface $profile): FormInterface
    {
        return $this->createForm(ProfileContactFormType::class, $profile->getContact());
    }
}
