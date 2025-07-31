<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Builder\BusinessProfile;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessProfileFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\SetupService;
use App\Entity\User;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class ProfileCreationPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly SetupService $setupService,
        private readonly FlashBagInterface $flashBag,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Security $security,
        private readonly Environment $twig
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        /** @var User $user */
        $user = $this->security->getUser(); // Obtém o usuário logado

        if (!$user) {
            // Este caso não deveria ser alcançado com IsGranted('ROLE_USER'), mas é um fallback
            $this->flashBag->add(Toast::ERROR, "Usuário não autenticado.");
            return new RedirectResponse($this->urlGenerator->generate('app_login'));
        }

        $form = $this->formFactory->create(BusinessProfileFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {

            if($form->isValid()) {
                try {
                    $this->setupService->create($form, $user); // Passa o objeto User
                    $this->flashBag->add(Toast::SUCCESS, "Perfil de negócio criado com sucesso!");
                    // Sucesso: Redireciona para o dashboard do perfil comercial
                    return new RedirectResponse($this->urlGenerator->generate('app_business.dashboard'));
                } catch (\App\Exception\UserFacingException $e) { // Captura exceções de negócio
                    $this->flashBag->add(Toast::ERROR, $e->getMessage());
                } catch (\Throwable $th) { // Captura outras exceções inesperadas
                    $this->flashBag->add(Toast::ERROR, "Algo deu errado, não foi possível criar o perfil de negócio.");
                }
            }else{

                foreach ($form->all() as $child) {
                    if (!$child->isValid()) {
                        foreach ($child->getErrors(true) as $error) {
                           $this->flashBag->add(Toast::ERROR, $error->getMessage());
                        }
                    }
                }
            }
            
            return new RedirectResponse($this->urlGenerator->generate('app_business.profile_create_wizard_start'));
        }

        // Se o formulário não foi submetido, não é válido, ou houve um erro,
        // renderiza o template novamente com o formulário (e possíveis erros/flashes).
        return new Response(
            $this->twig->render('@AppBusiness/business_profile/create_wizard.html.twig', [
                'form' => $form->createView(),
                'pageTitle' => 'Criar perfil de negócio',
            ])
        );
    }
}
