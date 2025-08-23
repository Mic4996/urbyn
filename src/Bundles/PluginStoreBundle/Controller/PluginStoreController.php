<?php

namespace App\Bundles\PluginStoreBundle\Controller;

use App\Bundles\PluginStoreBundle\Repository\PluginRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class PluginStoreController extends AbstractController
{
    /**
     * Rota para a loja de plugins.
     * Lista todos os plugins disponíveis para o usuário.
     */
    #[Route('/', name: 'plugin_store')]
    public function index(PluginRepository $pluginRepository): Response
    {
        return new Response('ok');
        /* // Busca todos os plugins ativos no banco de dados
        $plugins = $pluginRepository->findBy(['active' => true]);

        // Renderiza o template Twig e passa a lista de plugins
        return $this->render('@Plugin/plugin_store/index.html.twig', [
            'plugins' => $plugins,
        ]); */
    }
}
