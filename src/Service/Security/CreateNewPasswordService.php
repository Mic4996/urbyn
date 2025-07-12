<?php

namespace App\Service\Security;

use App\Entity\User;
use App\Entity\UserAuthenticationMethod;
use App\Entity\UserToken;
use App\Enum\UserAuthenticationMethodType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class CreateNewPasswordService
{
    // O construtor permanece o mesmo
    public function __construct(
        private readonly PasswordChangedNotifier $notifier,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    // O método agora é mais direto
    public function execute(User $user, UserToken $userToken, string $plainPassword): void 
    {
        $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
        $user->setPassword($hashedPassword);

        // A transação garante que a senha só é alterada se o token for removido com sucesso.
        $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($user, $userToken) {

            if(!$user->hasNativeAuth()) {
                // Methodo de autenticação do usuário
                $method = new UserAuthenticationMethod(
                    $user, UserAuthenticationMethodType::NATIVE
                );
                $user->addAuthenticationMethod($method);
            }

            $em->persist($user);
            $em->remove($userToken);
        });

        // Após a transação ser concluída com sucesso, notifica o usuário.
        try {
            $this->notifier->send($user);
        } catch (\Throwable $e) {
            // Se o e-mail de notificação falhar, não queremos quebrar a aplicação inteira.
            // O usuário já redefiniu a senha. Apenas logamos o erro.
            $this->logger->info(
                "Não foi possivel enviar o e-mail de confirmação de alteração de senha para o usuario.",
                [
                    'message' => $e->getMessage(),
                    'userId' => $user->getId()
                ]
            );
        }
    }
}