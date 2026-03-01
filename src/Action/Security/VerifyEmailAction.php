<?php
// src/Action/Security/VerifyEmailAction.php

namespace App\Action\Security;

use App\Builder\Contracts\ActionInterface;
use App\Entity\User;
use App\Enum\TokenPurpose;
use App\Enum\UserEmailStatus;
use App\Exception\UserFacingException;
use App\Security\Exception\InvalidEmailVerificationTokenException;
use App\Service\Security\UserTokenManager;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class VerifyEmailAction implements ActionInterface
{
    public const SIMPLE_VERIFY = 'simple_verify';
    public const VERIFY_CHANGE = 'verify_change';

    public function __construct(
        #[Target('email_verification_resend.limiter')]
        private RateLimiterFactoryInterface $emailVerificationResendLimiter,
        private UserTokenManager $tokenManager,
        private EntityManagerInterface $em,
        private FlashBagInterface $flashBag,
        private UrlGeneratorInterface $router,
        private LoggerInterface $logger,
        private Security $security,
    ) {
    }

    public function execute(Request $request, array $options = []): Response
    {
        $action = $options['action'];

        /** @var User|null $loggedInUser */
        $loggedInUser = $this->security->getUser();
        $tokenString = $request->attributes->get('token');

        if($loggedInUser !== null){
            // Liberar o Rate Limiter. Usa o ID do usuário como chave para o limite.
            $limiter = $this->emailVerificationResendLimiter->create($loggedInUser->getId());
            $limiter->reset();
        }

        // Determinamos o destino final do redirecionamento.
        $redirectRoute = 'app_login';
        //$redirectParams = [];
        if ($loggedInUser) {
            // Se o usuário está logado, ele deve voltar para o seu hub/perfil.
            $redirectRoute = 'app_user.hub';
            //$redirectParams = ['handle' => $loggedInUser->getHandle()];
        }

        try {
            // A validação do token e a busca do usuário agora são responsabilidade do TokenManager.
            // Este método retorna um User ou null se o token for inválido.
            $userToVerify = $this->tokenManager->findUserByValidToken($tokenString, TokenPurpose::EMAIL_VERIFICATION);
            if($userToVerify === null){
                throw new InvalidEmailVerificationTokenException('Este link de verificação é inválido ou já expirou. Por favor, solicite um novo.');
            }

            // Se chegamos aqui, o token é válido. Executamos a lógica de negócio.
            $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($userToVerify, $tokenString, $action) {

                if($action === self::VERIFY_CHANGE) {
                    $change = $userToVerify->getPendingEmailChange();
                    if($change === null) {
                        throw new UserFacingException("Algo deu errado! Você precisará reiniciar o processo.");
                    }

                    // Confirma que o usuario verificou seu email atual
                    $change->setConfirmedOldEmailAt(new \DateTimeImmutable());
                    $em->persist($change);

                    // Atualiza o status do email atual
                    $userToVerify->setEmailStatus(UserEmailStatus::UNCONFIRMED)
                        ->setEmail($change->getNewEmail());
                }

                elseif($action === self::SIMPLE_VERIFY) {
                    $userToVerify->setEmailStatus(UserEmailStatus::CONFIRMED);
                }
                
                // Remove o token para que não possa ser usado novamente.
                $userToken = $em->getRepository(\App\Entity\UserToken::class)->findOneBy(['token' => $tokenString]);
                if ($userToken) {
                    $em->remove($userToken);
                }
            });

            // Preparamos a mensagem de sucesso.
            $this->flashBag->add(Toast::SUCCESS, 'Seu e-mail foi verificado com sucesso!');

        } catch (InvalidEmailVerificationTokenException|UserFacingException $e) {
            // Se qualquer etapa da validação do token falhar, preparamos a mensagem de erro.
            $this->flashBag->add(Toast::ERROR, $e->getMessage());
        } catch (\Throwable $e) {
            $this->flashBag->add(Toast::ERROR, "Algo deu errado! Não foi possível verificar seu email.");
            // Registrar erro desconhecido
            $this->logger->error(
                "Não foi possivel verificar o email do usuario: ",
                [
                    "message" => $e->getMessage(),
                    "user" => $loggedInUser === null ? null : $loggedInUser->getEmail()

                ]
            );
        }

        return new RedirectResponse($this->router->generate($redirectRoute));
    }
}