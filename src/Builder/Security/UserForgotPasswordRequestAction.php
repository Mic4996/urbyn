<?php

namespace App\Builder\Security;

use App\Builder\Contracts\ActionInterface;
use App\Entity\User;
use App\Enum\TokenPurpose;
use App\Form\Security\ConfirmActionFormType;
use App\Mailer\Security\PasswordResetMailer;
use App\Service\Security\UserTokenManager;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class UserForgotPasswordRequestAction implements ActionInterface
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private UserTokenManager $tokenManager,
        private PasswordResetMailer $mailer,
        private UrlGeneratorInterface $urlGenerator,
        private FlashBagInterface $flashBag,
        #[Target('password_reset.limiter')]
        private RateLimiterFactoryInterface $passwordResetLimiter,
        private LoggerInterface $logger,
        private Security $security
    ) {
    }
    
    public function execute(Request $request, array $options = []): Response
    {
        $user = $this->getAuthenticatedUser();
        
        // Usamos o novo formulário de confirmação simples
        $form = $this->formFactory->create(ConfirmActionFormType::class);
        $form->handleRequest($request);

        // A lógica de negócio agora está toda aqui
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Aplicamos o Rate Limiter
                $limiter = $this->passwordResetLimiter->create($request->getClientIp());
                if (false === $limiter->consume()->isAccepted()) {
                    throw new TooManyRequestsHttpException();
                }

                // Se tudo estiver ok, criamos o token e enviamos o e-mail
                $token = $this->tokenManager->createToken($user, TokenPurpose::PASSWORD_RESET, '+1 hour');
                $this->mailer->send($user, $token);
                
                $this->flashBag->add(Toast::SUCCESS, 'Um link para redefinição de senha foi enviado para seu e-mail.');

            } catch (TooManyRequestsHttpException $e) {
                $this->flashBag->add(Toast::ERROR, 'Você fez muitas solicitações. Por favor, aguarde um pouco.');
            } catch (\Throwable $th) {
                $this->flashBag->add(Toast::ERROR, 'Falha ao processar sua solicitação.');
                // Registrar erro desconhecido
                $this->logger->error(
                    "Não foi possivel solicitar a redefinição de senha do usuario: ",
                    [
                        "message" => $th->getMessage(),
                        "user" => $user->getEmail()

                    ]
                );
            }
        }
        
        // Em qualquer caso, redireciona de volta para a página de perfil
        return new RedirectResponse($this->urlGenerator->generate("app_user.profile"));
    }

    private function getAuthenticatedUser(): User
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedHttpException('Você precisa estar logado para realizar esta ação.');
        }
        return $user;
    }
}