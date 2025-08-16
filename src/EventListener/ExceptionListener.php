<?php

namespace App\EventListener;

use App\Security\Exception\GoogleAccountAlreadyLinkedException;
use App\Security\Exception\GoogleAccountConnectionException;
use App\Security\Exception\GoogleAccountMismatchException;
use App\Support\UI\Toast;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

class ExceptionListener
{
    public function __construct(
        private RouterInterface $router,
        private FlashBagInterface $flashBag
        ){}

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: 99)]
    public function onKernelException(ExceptionEvent $event): void
    {
        // Obtém a exceção lançada
        $exception = $event->getThrowable();
    
        // Define as ações para cada tipo de exceção
        $response = match (true) {
            $exception instanceof GoogleAccountMismatchException,
            $exception instanceof GoogleAccountAlreadyLinkedException,
            $exception instanceof GoogleAccountConnectionException => $this->handleException(
                $event,
                'app_user.preferences',
                $exception->getMessage()
            ), 

            default => null,
        };
    
        // Se uma resposta foi criada, define-a no evento
        if ($response !== null) {
            $event->setResponse($response);
        }
    }
    
    /**
     * Método auxiliar para tratar exceções e criar uma resposta de redirecionamento.
     *
     * @param ExceptionEvent $event O evento de exceção.
     * @param string $route A rota para redirecionar.
     * @param string|null $message A mensagem de erro (opcional).
     * @param array $parameters Parâmetros adicionais para a rota (opcional).
     * @return RedirectResponse A resposta de redirecionamento.
     */
    private function handleException(ExceptionEvent $event, string $route, ?string $message = null, array $parameters = [], string $toast = Toast::ERROR): RedirectResponse
    {
        // Adiciona a mensagem de erro ao flash bag, se fornecida
        if ($message !== null) {
            $this->flashBag->add($toast, $message);
        }
    
        // Para a propagação do evento
        $event->stopPropagation();
        try {
            $url = $this->router->generate($route, $parameters);
        } catch (\Exception $e) {
            $url = '/'; // ou uma rota segura padrão
        }
        // Retorna a resposta de redirecionamento
        return new RedirectResponse($url);
    }
}