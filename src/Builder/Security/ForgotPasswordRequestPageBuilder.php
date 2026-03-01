<?php
// src/Builder/Security/ForgotPasswordRequestPageBuilder.php

namespace App\Builder\Security;

use App\Builder\Contracts\PageBuilderInterface;
use App\DTO\Security\RequestPasswordResetDTO;
use App\Enum\TokenPurpose;
use App\Form\Security\ForgotPasswordRequestFormType;
use App\Mailer\Security\PasswordResetMailer;
use App\Repository\UserRepository;
use App\Security\Exception\SocialAuthenticationOnlyException;
use App\Service\Security\UserTokenManager;
use App\Support\UI\Toast;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class ForgotPasswordRequestPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private FormFactoryInterface $formFactory,
        private UserTokenManager $tokenManager,
        private PasswordResetMailer $mailer,
        private UrlGeneratorInterface $urlGenerator,
        private FlashBagInterface $flashBag,
        #[Target('password_reset.limiter')]
        private RateLimiterFactoryInterface $passwordResetLimiter,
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
                $this->handleValidRequest($request, $dto);

                // A flash message de sucesso genérica é sempre adicionada se nenhuma exceção ocorrer
                $this->flashBag->add(
                    Toast::SUCCESS,
                    'Se uma conta com este e-mail existir, um link para redefinição de senha foi enviado.'
                );

            } catch (TooManyRequestsHttpException $e) {
                $this->flashBag->add(Toast::ERROR, 'Você fez muitas solicitações de redefinição de senha. Por favor, aguarde um pouco antes de tentar novamente.');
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
     * @throws SocialAuthenticationOnlyException
     * @throws TooManyRequestsHttpException
     * @throws \Throwable
     */
    private function handleValidRequest(Request $request, RequestPasswordResetDTO $dto): void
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

        // Cria um limitador específico para o IP do cliente.
        $limiter = $this->passwordResetLimiter->create($request->getClientIp());
        
        // Tenta "consumir" um token do limitador.
        if (false === $limiter->consume()->isAccepted()) {
            // Se não houver tokens disponíveis, lança uma exceção.
            // O Symfony irá capturar isso e mostrar uma página de erro 429 "Too Many Requests".
            throw new TooManyRequestsHttpException();
        }

        // Se tudo estiver ok, criamos o token e enviamos o e-mail.
        $token = $this->tokenManager->createToken($user, TokenPurpose::PASSWORD_RESET, '+1 hour');
        $this->mailer->send($user, $token);
    }
}

