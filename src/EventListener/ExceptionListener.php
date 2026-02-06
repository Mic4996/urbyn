<?php

namespace App\EventListener;

use App\Bundles\Core\Contracts\Platform\PluginClientExceptionInterface;
use App\Bundles\Core\Exception\Workspace\WorkspaceNotFoundException;
use App\Contracts\RedirectableExceptionInterface;
use App\Security\Exception\GoogleAccountAlreadyLinkedException;
use App\Security\Exception\GoogleAccountConnectionException;
use App\Security\Exception\GoogleAccountMismatchException;
use App\Support\UI\Toast;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;
use Twig\Environment;

class ExceptionListener
{
    public function __construct(
        private RouterInterface $router,
        private FlashBagInterface $flashBag,
        private Environment $twig
        ){}

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: 99)]
    public function onKernelException(ExceptionEvent $event): void
    {
        // Obtém a exceção lançada
        $exception = $event->getThrowable();

        // Prioridade Máxima: Exceções que sabem para onde ir
        if ($exception instanceof RedirectableExceptionInterface) {
            // Se for erro de plugin, podemos forçar um Toast de Aviso
            $toastType = ($exception instanceof PluginClientExceptionInterface) ? Toast::WARNING : Toast::ERROR;
            
            $response = $this->handleRedirectableException($event, $exception, $toastType);
            $event->setResponse($response);
            return;
        }
        // Tratamento de exceções redirecionáveis
       /*  if ($exception instanceof RedirectableExceptionInterface) {
            $response = $this->handleRedirectableException($event, $exception);
            $event->setResponse($response);
            return;
        } */
    
        // Define as ações para cada tipo de exceção
        $response = match (true) {
            /* $exception instanceof NotFoundHttpException => new Response(
                $this->twig->render('bundles/TwigBundle/views/404.html.twig'),
                Response::HTTP_NOT_FOUND
            ), */
            $exception instanceof WorkspaceNotFoundException => $this->handleExceptionWithUrl(
                $event,
                $exception->getWizardUrl(),
                //$exception->getMessage(),
                //Toast::ERROR
            ),
    
            $exception instanceof GoogleAccountMismatchException,
            $exception instanceof GoogleAccountAlreadyLinkedException,
            $exception instanceof GoogleAccountConnectionException => $this->handleException(
                $event,
                'app_user.preferences',
                $exception->getMessage()
            ),

            // Tratamento da exceção de conta indisponível
            /* $exception instanceof CommercialAccountUnavailableException => new Response(
                $this->twig->render('bundles/CommercialBundle/views/unavailable.html.twig', [
                    'message' => $exception->getMessage(),
                    'commercialAccount' => $exception->getCommercialAccount()
                ]),
                $exception->getStatusCode()
            ), */

            // Depreciado
            /* $exception instanceof ResolverParamNotFoundException => $this->handleException(
                $event,
                $exception->getRedirectRoute(),
                $exception->getMessage(),
                $exception->getRedirectParams(),
                Toast::ERROR
            ), */
            
            //$exception instanceof HttpExceptionInterface => $this->handleHttpExceptionResponse($exception),

            default => null,
        };
    
        // Se uma resposta foi criada, define-a no evento
        if ($response !== null) {
            $event->setResponse($response);
        }
    }

    private function handleExceptionWithUrl(ExceptionEvent $event, string $url, ?string $message = null, string $toast = Toast::ERROR): RedirectResponse
    {
        // Adiciona a mensagem de erro ao flash bag, se fornecida
        if ($message !== null) {
            $this->flashBag->add($toast, $message);
        }
    
        // Para a propagação do evento
        $event->stopPropagation();
        return new RedirectResponse($url);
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
    
    /**
     * Método auxiliar para renderizar páginas de erro HTTP.
     */
/*     private function handleHttpExceptionResponse(HttpExceptionInterface $exception): Response
    {
        $statusCode = $exception->getStatusCode();

        return match ($statusCode) {
            Response::HTTP_BAD_REQUEST => new Response(
                $this->twig->render('bundles/TwigBundle/views/400.html.twig'),
                $statusCode
            ),
            Response::HTTP_INTERNAL_SERVER_ERROR => new Response(
                $this->twig->render('bundles/TwigBundle/views/500.html.twig'),
                $statusCode
            ),
            default => new Response(
                $this->twig->render('bundles/TwigBundle/views/error.html.twig', [
                    'status_code' => $statusCode,
                ]),
                $statusCode
            ),
        };
    } */

/**
 * Trata qualquer exceção que implemente RedirectableExceptionInterface
 */
private function handleRedirectableException(ExceptionEvent $event, RedirectableExceptionInterface $exception): Response
{
    if ($exception->isAutoRedirect() && $exception->getRedirectRoute() !== null) {
        return $this->handleException(
            $event,
            $exception->getRedirectRoute(),
            $exception->getMessage(),
            $exception->getRedirectParams()
        );
    }

    // Caso não seja auto-redirect, renderiza uma página com botão de retorno
    $event->stopPropagation();

    $url = null;
    try {
        if ($exception->getRedirectRoute() !== null) {
            $url = $this->router->generate(
                $exception->getRedirectRoute(),
                $exception->getRedirectParams()
            );
        }
    } catch (\Exception $e) {
        // fallback seguro
        $url = '/';
    }

    $html = $this->twig->render('bundles/TwigBundle/views/redirectable_exception.html.twig', [
        'status_code' => $exception->getStatusCode(),
        'message' => $exception->getMessage(),
        'redirectUrl' => $url,
    ]);

    return new Response($html, $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 403);
}
}
