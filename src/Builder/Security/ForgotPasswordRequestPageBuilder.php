<?php

namespace App\Builder\Security;

use App\Builder\Contracts\PageBuilderInterface;
use App\DTO\Security\RequestPasswordResetDTO;
use App\Form\Security\ForgotPasswordRequestFormType;
use App\Repository\UserRepository;
use App\Security\Exception\SocialAuthenticationOnlyException;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;

final class ForgotPasswordRequestPageBuilder implements PageBuilderInterface
{
    private FlashBagInterface $flashBag;

    public function __construct(
        private CsrfTokenManagerInterface $csrfTokenManager,
        private RequestStack $requestStack,
        private UserRepository $userRepository,
        private FormFactoryInterface $formFactory,
        private Environment $twig,
    ) {
        $this->flashBag = $requestStack->getSession()->getFlashBag();
    }
    
    public function build(Request $request, array $options = []): Response
    {
        $dto = new RequestPasswordResetDTO();
        $form = $this->formFactory->create(ForgotPasswordRequestFormType::class, $dto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) 
        {
            $redirect = $this->handleFormSubmission($form);
            if ($redirect instanceof RedirectResponse) {
                return $redirect;
            }
        }

        return new Response($this->twig->render('security/forgot_password_request.html.twig', [
            "form" => $form->createView()
        ]));
    }

    private function handleFormSubmission(FormInterface $form): void
    {
        $email = $form->get('email')->getData();
        $user = $this->userRepository->findOneBy(['email' => $email]);
        if (!$user) {
            throw new UserNotFoundException('Se uma conta com este e-mail existir em nosso sistema, um link para redefinição de senha foi enviado.');
        }

        // Verificamos se o usuário tem uma senha nativa.
        if (!$user->hasNativeAuth()) {
            throw new SocialAuthenticationOnlyException(
                'Sua conta foi criada com Google. Para definir uma senha, utilize a opção "Criar Senha" em seu perfil.'
            );
        }

       /*  // Se tudo estiver ok, envia o link de redefinição de senha
        $result = $this->forgotPasswordRequestService->sendResetEmail($user);
        if (!$result) {
            $this->flashBag->add(
                Toast::ERROR, 
                'Erro ao enviar o link de redefinição de senha. Por favor, tente novamente mais tarde.'
            );
            return null;
        }

        return $this->routeHelper->redirectTo(
            route: "app_login",
            bundle: new AuthConst(),
        ); */
    }


/*     private function validateReset(User $user): ?RedirectResponse
    {
        $attempt = $this->securityAttemptLockService->getAttemptLockByType(
            $user, 
            SecurityAttemptLockType::LOCK_TYPE_PASSWORD_RESET
        );
        
        if ($attempt && $attempt->isLocked()) {
            $this->flashBag->add(
                Toast::ERROR, 
                'Você já solicitou a redefinição de senha recentemente. Por favor, aguarde alguns minutos antes de tentar novamente.'
            );
            return $this->routeHelper->redirectTo(
                route: "app_login",
                bundle: new AuthConst(),
            );
        }

        return null;
    } */

}