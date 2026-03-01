<?php
namespace App\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;

class LoginAttemptSubscriber implements EventSubscriberInterface
{
    private RequestStack $requestStack;

    public function __construct(
        #[Target('login_attempts.limiter')]
        private readonly RateLimiterFactoryInterface $loginAttemptsLimiter, RequestStack $requestStack)
    {
        $this->loginAttemptsLimiter = $loginAttemptsLimiter;
        $this->requestStack = $requestStack;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginFailureEvent::class => 'onLoginFailure',
        ];
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if (!$request) {
            return;
        }

        $ip = $request->getClientIp();
        if (!$ip) {
            return;
        }

        $limiter = $this->loginAttemptsLimiter->create($ip);
        $limiter->consume(1);  // Cada falha consome 1 tentativa
    }
}
