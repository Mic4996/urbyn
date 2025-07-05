<?php
// src/Builder/Security/ForgotPasswordRequestPageBuilder.php

namespace App\Builder\Security;

use App\Builder\Contracts\PageBuilderInterface;
use App\DTO\Security\RequestPasswordResetDTO;
use App\Form\Security\ForgotPasswordRequestFormType;
use App\Repository\UserRepository;
use App\Security\Exception\SocialAuthenticationOnlyException;
use App\Service\Security\PasswordResetMailer;
use App\Service\Security\PasswordResetTokenManager;
use App\Support\UI\Toast;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class ForgotPasswordRequestPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private FormFactoryInterface $formFactory,
        private PasswordResetTokenManager $tokenManager,
        private PasswordResetMailer $mailer,
        private UrlGeneratorInterface $urlGenerator,
        private FlashBagInterface $flashBag,
        private Environment $twig,
    ) {
    }
    
    public function build(Request $request, array $options = []): Response
    {
        $dto = new RequestPasswordResetDTO();
        $form = $this->formFactory->create(ForgotPasswordRequestFormType::class, $dto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // O método handle agora só precisa do DTO, pois já foi validado
                $this->handleValidRequest($dto);

                // A flash message de sucesso genérica é sempre adicionada se nenhuma exceção ocorrer
                $this->flashBag->add(
                    Toast::SUCCESS,
                    'Se uma conta com este e-mail existir, um link para redefinição de senha foi enviado.'
                );

            } catch (SocialAuthenticationOnlyException $e) {
                // Captura a falha específica para contas sociais e adiciona a mensagem de erro correta
                $this->flashBag->add(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $th) {
                // Captura qualquer outro erro (ex: falha no envio do e-mail) e adiciona uma mensagem genérica
                $this->flashBag->add(Toast::ERROR, 'Falha ao processar sua solicitação. Tente novamente mais tarde.');
            }
            return new RedirectResponse($this->urlGenerator->generate("app_login"));
        }

        // Se o formulário não for válido ou não foi enviado, renderiza a página com os erros
        return new Response($this->twig->render('security/forgot_password_request.html.twig', [
            "form" => $form->createView()
        ]));
    }

    /**
     * Ouve um DTO válido e executa a lógica de negócio.
     * @throws SocialAuthenticationOnlyException
     * @throws \Throwable
     */
    private function handleValidRequest(RequestPasswordResetDTO $dto): void
    {
        $user = $this->userRepository->findOneBy(['email' => $dto->email]);

        // Se o usuário não existe, o método simplesmente termina. Nenhuma exceção, nenhuma pista.
        if (!$user) {
            return;
        }

        // Se o usuário existe, verificamos se ele pode resetar a senha.
        if (!$user->hasNativeAuth()) {
            throw new SocialAuthenticationOnlyException(
                'Sua conta foi criada com Google. Para definir uma senha, utilize a opção "Criar Senha" em seu perfil.'
            );
        }

        // Se tudo estiver ok, criamos o token e enviamos o e-mail.
        $token = $this->tokenManager->createToken($user);
        $this->mailer->send($user, $token);
    }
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

