<?php

namespace App\Security;

use App\Entity\User;
use App\Entity\UserGoogleAccount;
use App\Repository\UserGoogleAccountRepository;
use App\Security\Exception\GoogleAccountAlreadyLinkedException;
use App\Security\Exception\GoogleAccountConnectionException;
use App\Security\Exception\GoogleAccountMismatchException;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use HWI\Bundle\OAuthBundle\Connect\AccountConnectorInterface;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class OAuthUserConnector implements AccountConnectorInterface
{
    public function __construct(
        private EntityManagerInterface $em, 
        private LoggerInterface $logger, 
        private UserGoogleAccountRepository $googleAccountRepository,
        private FlashBagInterface $flashBag){}

    /**
     * Conecta a resposta do OAuth ao usuário atualmente logado.
     */
    public function connect(UserInterface $user, UserResponseInterface $response): ?User
    {
        // Garante que estamos lidando com a nossa entidade User
        if (!$user instanceof User) {
            throw new \InvalidArgumentException('Expected instance of App\Entity\User.');
        }

        $googleId = $response->getUserIdentifier();
        if (!$googleId) {
            throw new GoogleAccountConnectionException('A resposta do Google não contém um identificador.');
        }

        $email = $response->getEmail();

        if ($email && $user->getEmail() !== $email) {
            throw new GoogleAccountMismatchException(
                context: [
                    'userId' => $user->getId(),
                    'googleId' => $googleId,
                    'email' => $email
                ]
            );
        }

        $existingGoogleAccount = $this->googleAccountRepository->findOneBy(['googleId' => $googleId]);
        if ($existingGoogleAccount && $existingGoogleAccount->getUser()->getId() !== $user->getId()) {
            throw new GoogleAccountAlreadyLinkedException(
                context: [
                    'userId' => $user->getId(),
                    'googleId' => $googleId,
                    'email' => $email
                ]
            );
        }

        try {
            $googleAccount = $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($user, $googleId, $email, $response): User {
                $googleAccount = $user->getGoogleAccount() ?? new UserGoogleAccount($user, $googleId);

                $googleAccount
                    ->setEmail($email)
                    ->setName($response->getRealName())
                    ->setPictureUrl($response->getProfilePicture());

                $user->setGoogleAccount($googleAccount);
                $em->persist($user);

                return $user;
            });

            $this->flashBag->add(Toast::SUCCESS, 'Conta do Google conectada com sucesso.');
            $this->logger->info('OAuthUserConnector: connect', [
                'message' => 'Conta do Google conectada com sucesso.',
                'userId' => $user->getId(),
                'googleId' => $googleId,
                'email' => $email
            ]);

            return $user;
        } catch (\Throwable $e) {
            throw new GoogleAccountConnectionException(
                context: [
                    'userId' => $user->getId(),
                    'googleId' => $googleId,
                    'email' => $email,
                    'message' => $e->getMessage()
                ]
            );
        }

    }
}