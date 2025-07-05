<?php
namespace App\Security\User;

use App\Security\Resolver\GoogleOAuthUserResolver;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use HWI\Bundle\OAuthBundle\Security\Core\User\OAuthAwareUserProviderInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class CustomOAuthUserProvider implements OAuthAwareUserProviderInterface
{
    public function __construct(
         private readonly GoogleOAuthUserResolver $userResolver
         ) {}

    /**
     * @param UserResponseInterface $response
     * @return UserInterface|null
     */
    public function loadUserByOAuthUserResponse(UserResponseInterface $response): ?UserInterface
    {
        return $this->userResolver->resolveOrCreate($response);
    }

}
