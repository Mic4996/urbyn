<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Form\ProfileContactFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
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

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class ProfileContactController extends AbstractController
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe o formulário de dados de contato do perfil comercial.
     *
     * @return Response
     */
    #[Route('/contact', name: 'contact', methods: ['GET'])]
    public function contact(): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        $form = $this->getForm($commercialAccount);
        return $this->render('@AppBusiness/business_profile/contact.html.twig', [
            'commercialAccount' => $commercialAccount,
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
    #[Route('/contact/update', name: 'contact_update', methods: ['POST'])]
    public function update(Request $request, CommercialContactService $contactService): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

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

        return $this->redirectToRoute('app_business.contact');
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

    /**
     * Obtém o perfil comercial ou adiciona um flash e retorna nulo se não encontrado.
     *
     * @return CommercialAccount|null
     */
    private function getCommercialAccountOrRedirect(): ?CommercialAccount
    {
        $commercialAccount = $this->businessContext->getCommercialAccount();
        if ($commercialAccount === null) {
            $this->logger->error('CommercialAccount nulo após a requisição.');
            $this->addFlash(Toast::ERROR, 'Não foi possível acessar seu perfil comercial.');
        }

        return $commercialAccount;
    }
}
