<?php

namespace App\Action\Security;

use App\Builder\Contracts\ActionInterface;
use App\Entity\User;
use App\Enum\TokenPurpose;
use App\Exception\UserFacingException;
use App\Mailer\Security\EmailChangeMailer;
use App\Service\Security\UserTokenManager;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class ResendVerifyEmailToChangeAction implements ActionInterface
{
    public function __construct(
        private Security $security,
        private UserTokenManager $tokenManager,
        private EmailChangeMailer $mailer,
        #[Target('email_verification_resend.limiter')]
        private RateLimiterFactoryInterface $emailVerificationResendLimiter,
        private UrlGeneratorInterface $urlGenerator,
        private FlashBagInterface $flashBag,
        private LoggerInterface $logger
    ) {}

    public function execute(Request $request, array $options = []): Response 
    {
        /** @var User|null $user */
        $user = $this->security->getUser();
        if (!$user) {
            throw new AccessDeniedException('Você precisa estar logado para realizar esta ação.');
        }

        try {
            // Aplica o Rate Limiter. Usa o ID do usuário como chave para o limite.
            $limiter = $this->emailVerificationResendLimiter->create($user->getId());
            if (false === $limiter->consume()->isAccepted()) {
                throw new TooManyRequestsHttpException();
            }

            $change = $user->getPendingEmailChange();
            if($change === null) {
                throw new UserFacingException("Não foi encontrado um processo de alteração de e-mail pendente.");
            }

            // Cria o token de verificação.
            $userToken = $this->tokenManager->createToken(
                $user, TokenPurpose::EMAIL_VERIFICATION, '+15 minutes'
            );

            // Envia o e-mail de confirmação.
            $this->mailer->send($user, $userToken);

            $this->logger->info('Processo de alteração de e-mail reiniciado pelo usuário.', [
                'user_id' => $user->getId(),
                'new_email_pending' => $change->getNewEmail()
            ]);

            $this->flashBag->add(Toast::SUCCESS, "Um novo e-mail de verificação foi enviado para sua caixa de entrada.");

        } catch (UserFacingException $e) {
            $this->flashBag->add(Toast::WARNING, $e->getMessage());
        } catch (TooManyRequestsHttpException $e) {
            $this->flashBag->add(Toast::WARNING, 'Você solicitou o reenvio muitas vezes. Por favor, aguarde um pouco antes de tentar novamente.');
        } catch (\Throwable $e) {
            $this->flashBag->add(Toast::ERROR, 'Ocorreu um erro ao reenviar o e-mail. Por favor, tente novamente mais tarde.');
            // Registrar erro desconhecido
            $this->logger->error(
                "Não foi possivel reenviar a verificação de alteração de email do usuario: ",
                [
                    "message" => $e->getMessage(),
                    "user" => $user->getEmail()

                ]
            );
        }
        
        // Em todos os casos, redireciona de volta para a página de perfil.
        return new RedirectResponse($this->urlGenerator->generate("app_user.profile"));
    }
}