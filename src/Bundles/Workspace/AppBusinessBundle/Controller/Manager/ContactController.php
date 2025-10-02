<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Manager;

use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Form\ProfileContactFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\CommercialContactService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    '/contact',
    name: 'contact.',
    defaults: [
        'context' => BusinessContext::MANAGER,
        '_business_id' => [
            'fail_route' => 'business_manager.profile.index',
            'fail_params' => ['business_id' => null]
        ]
    ],
    methods: ['GET', 'POST']
)]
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
    public function index(CommercialAccount $commercialAccount): Response
    {
        $form = $this->getForm($commercialAccount);
        return $this->render('@AppBusiness/contact.html.twig', [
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
    public function update(CommercialAccount $commercialAccount, Request $request, CommercialContactService $contactService): Response
    {

        $form = $this->getForm($commercialAccount);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $contactService->saveContact($form, $commercialAccount);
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

        return $this->redirectToRoute('business_manager.contact.index', [
            'business_id' => $commercialAccount->getId()
        ]);
    }

    /**
     * Cria e retorna o formulário de contato.
     *
     * @param CommercialAccount $commercialAccount
     * @return FormInterface
     */
    private function getForm(CommercialAccount $commercialAccount): FormInterface
    {
        return $this->createForm(ProfileContactFormType::class, $commercialAccount->getContact());
    }
}
