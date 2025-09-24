<?php

namespace App\Builder\Security;

use App\Builder\Contracts\PageBuilderInterface;
use App\Entity\User;
use App\Form\Security\RegisterFormType;
use App\Security\Exception\EmailAlreadyInUseException;
use App\Security\Resolver\EmailPasswordUserResolver;
use App\Support\UI\Toast;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class CreateUserAccountPageBuilder implements PageBuilderInterface
{

    public function __construct(
        private EmailPasswordUserResolver $emailPasswordUserResolver,
        private RequestStack $requestStack,
        private FormFactoryInterface $formFactory,
        private UrlGeneratorInterface $urlGenerator,
        private FlashBagInterface $flashBag,
        private Environment $twig
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        $form = $this->formFactory->create(RegisterFormType::class, null, [
            "urlRedirect" => $request->query->get('redirect')
        ]);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid())
        {
            try {
                $user = $this->handleFormSubmission($form);
                $this->flashBag->add(Toast::SUCCESS, "Conta criada com sucesso! Você pode fazer login agora, ". $user->getFirstName() . ".");
                return new RedirectResponse(
                    $this->urlGenerator->generate("app_login")
                );
            }catch(EmailAlreadyInUseException $e){
                $this->flashBag->add(Toast::ERROR, $e->getMessage());
            }catch(\Throwable $th){
                $this->flashBag->add(Toast::ERROR, 'Erro ao criar sua conta. Por favor, tente novamente mais tarde.');
            }
            return new RedirectResponse(
                $this->urlGenerator->generate("app_register")
            );
        }
        
        return new Response($this->twig->render('security/register.html.twig', [
            "form" => $form->createView()
        ]));
    }

    private function handleFormSubmission(FormInterface $form): User
    {
        $email = $form->get('email')->getData();
        $firstName = $form->get('firstName')->getData();
        $lastName = $form->get('lastName')->getData();
        $plainPassword = $form->get('password')->getData();

        $user = $this->emailPasswordUserResolver->resolve(
            $email,
            $firstName,
            $lastName,
            $plainPassword
        );

        return $user;
    }
}
