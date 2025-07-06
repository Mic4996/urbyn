<?php
namespace App\Security\User;

use App\Entity\User;
use App\Entity\UserToken;
use App\Enum\TokenPurpose;
use App\Repository\UserTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class Remember
{
    public const REMEMBER_COOKIE_NAME = 'REMEMBERME';
    private const COOKIE_LIFETIME = 604800; // Tempo de vida do cookie (7 dias em segundos)

    public function __construct(
        private RequestStack $requestStack,
        private UserTokenRepository $userTokenRepository,
        private EntityManagerInterface $em,
        private string $appDomainName
    ) {}

    private function generateCookieValue(User $user): string
    {
        $tokenValue = bin2hex(random_bytes(32));

        $rememberToken = new UserToken(
            $tokenValue,
            $user,
           (new \DateTimeImmutable())->modify('+' . self::COOKIE_LIFETIME . ' seconds'),
           TokenPurpose::REMEMBER_ME
        );

        // Persist the remember token in the database
        $this->em->wrapInTransaction(function(EntityManagerInterface $em) use ($rememberToken, $user) {
            $existingToken = $this->userTokenRepository->findOneBy(['user' => $user, 'purpose' => TokenPurpose::REMEMBER_ME]);
            if ($existingToken) {
                // Remove the existing token if it exists
                $em->remove($existingToken);
            }
            $em->persist($rememberToken);
        });

        return $tokenValue;
    }

    public function setRememberCookie(User $user): string
    {
        $cookieValue = $this->generateCookieValue($user);
        // Definir o cookie com o token criptografado
        setcookie(self::REMEMBER_COOKIE_NAME, $cookieValue, [
            'expires' => time() + self::COOKIE_LIFETIME,
            'path' => '/',
            'domain' => '.' . $this->appDomainName,
            'secure' => true, // Somente HTTPS
            'httponly' => true, // Somente acessível pelo HTTP
            'samesite' => 'Lax', // Prevenir CSRF
        ]);

        return $cookieValue;
    }

    public function getCookie(): ?string {
        return @$_COOKIE[self::REMEMBER_COOKIE_NAME];
    }

    public function validateCookieValue(string $cookieValue): string
    {
        // Verifica se o cookie existe no banco de dados
        /** @var RememberToken|null $rememberToken */
        $rememberToken = $this->userTokenRepository->findOneBy(['token' => $cookieValue, 'purpose' => TokenPurpose::REMEMBER_ME]);

        if (!$rememberToken) {
            throw new AuthenticationException('Invalid remember token.');
        }

        // Verifica se o token expirou
        if ($rememberToken->getExpiresAt() < new \DateTimeImmutable()) {
            throw new AuthenticationException('Remember token expired.');
        }

        return $rememberToken->getUserIdentifier();
    }

    public function deleteRememberCookie(Response $response): void
    {
        // Limpa o cookie de "remember me"
        setcookie(self::REMEMBER_COOKIE_NAME, '', [
            'expires' => time() - 3600, // Expira no passado
            'path' => '/',
            'domain' => '.' . $this->appDomainName,
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        // Adiciona o cabeçalho para limpar o cookie na resposta
        $response->headers->clearCookie(self::REMEMBER_COOKIE_NAME);

        // definir o just_logged_out na sessão
        $this->requestStack->getSession()->set('just_logged_out', true);
    }

}