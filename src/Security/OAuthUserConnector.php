<?php
namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use HWI\Bundle\OAuthBundle\Connect\AccountConnectorInterface;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class OAuthUserConnector implements AccountConnectorInterface
{
    public function __construct(private EntityManagerInterface $em, private LoggerInterface $logger){}

    /**
     * Conecta a resposta do OAuth ao usuário atualmente logado.
     */
    public function connect(UserInterface $user, UserResponseInterface $response): void
    {
        // Garante que estamos lidando com a nossa entidade User
        if (!$user instanceof User) {
            return;
        }

        $email = $response->getEmail();
        $providerName = $response->getResourceOwner()->getName();
        $providerId = $response->getUserIdentifier();

        $this->logger->info(
            "App\Security\OAuthUserConnector::connect",
            [
                "email" => $email,
                "providerName" => $providerName,
                "providerId" => $providerId,
            ]
        );

    }
}