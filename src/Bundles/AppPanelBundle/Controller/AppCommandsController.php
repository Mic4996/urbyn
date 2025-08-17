<?php

namespace App\Bundles\AppPanelBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\KernelInterface;

#[Route('/commands', name: 'commands_')]
#[IsGranted("ROLE_ADMIN", statusCode:404, message:"Page not found")]
class AppCommandsController extends AbstractController
{
    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        try {
            $app = new Application($this->kernel);
            $app->setAutoExit(false);

            $allowedNamespaces = ['app', 'importmap', 'user', 'stripe'];
            $groups = [];

            foreach ($app->all() as $command) {
                if ($command->isHidden()) {
                    continue;
                }

                $name = $command->getName();       // nome principal
                $parts = explode(':', $name);
                $rootNs = $parts[0];               // primeiro segmento, ex: "app", "importmap", "stripe"

                if (!in_array($rootNs, $allowedNamespaces, true)) {
                    continue;
                }

                // agrupa pelo namespace raiz
                $groups[$rootNs][$name] = [
                    'name' => $name,
                    'description' => $command->getDescription(),
                    'aliases' => $command->getAliases()
                ];
            }

            // ordena namespaces e comandos
            ksort($groups);
            foreach ($groups as &$items) {
                ksort($items);
            }

        } catch (\Throwable $e) {
            $this->logger->error('Erro ao listar comandos do console.', ['exception' => $e]);
            $this->addFlash('error', 'Não foi possível carregar a lista de comandos.');
            $groups = [];
        }

        return $this->render('@AppPanel/commands/index.html.twig', [
            'commands' => $groups,
        ]);
    }
}
