<?php

namespace App\Bundles\Workspace\Commercial\Controller\Explore;

use App\Bundles\Core\Service\Platform\ShortcutProvider;
use App\Bundles\Workspace\Commercial\Repository\CommercialAccountRepository;
use App\Entity\User;
use App\Helper\RequestHelper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MyCityController extends AbstractController
{
    public function __construct(
        private readonly ShortcutProvider $shortcutProvider,
        private readonly CommercialAccountRepository $repo
    ) {}

    #[Route(path: '/my-city', name: 'my_city')]
    public function __invoke(Request $request): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        $addr = $user?->getAddress();
        $session = $request->getSession();

        // Prioridade: Coordenadas enviadas na URL (via JS de geolocalização)
        $lat = $request->query->get('lat');
        $lng = $request->query->get('lng');

        // Segunda opção: Se estiver logado, tenta o endereço do perfil
        if (!$lat && $user && $addr) {
            $lat = $addr->getCoordsLat();
            $lng = $addr->getCoordsLng();
        }

        // Terceira opção: Tenta recuperar da sessão (para visitantes que já permitiram o GPS)
        if (!$lat) {
            $lat = $session->get('_user_lat');
            $lng = $session->get('_user_lng');
        }

        $isHomepage = $request->query->getInt('page_number', 1) === 1 && !$request->query->get('q');

        // Se ainda não temos localização, renderizamos a página em "estado de espera"
        if (!$lat || !$lng) {
            return $this->render('@wpc/client/explore/my_city.html.twig', [
                'stores' => [],
                'shortcutProvider' => $this->shortcutProvider,
                'pagination' => null,
                'user_lat' => null,
                'user_lng' => null,
                'current_radius' => null,
                'city_name' => null,
                'is_logged' => (bool)$user,
                'needs_location' => true,
                'is_homepage' => $isHomepage,
            ]);
        }

        // Salva na sessão para não pedir de novo nesta navegação
        $session->set('_user_lat', $lat);
        $session->set('_user_lng', $lng);

        $radius = $request->query->getInt('radius', 15);
        $radius = max(5, min($radius, 50));

        // Busca os comerciais próximos usando o repositório
        $result = $this->getPaginatedCommercials($request, (float)$lat, (float)$lng, $radius, $user);
        $stores = $result['items'];
        $pagination = $result['pagination'];

        return $this->render('@wpc/client/explore/my_city.html.twig', [
            'stores' => $stores,
            'shortcutProvider' => $this->shortcutProvider,
            'pagination' => $pagination,
            'user_lat' => $lat,
            'user_lng' => $lng,
            'current_radius' => $radius,
            'city_name' => $addr ? $addr->getCity() : null,
            'is_logged' => (bool)$user,
            'needs_location' => false,
            'is_homepage' => $isHomepage,
        ]);
    }

    public function getPaginatedCommercials(Request $request, float $lat, float $lng, float $radius, ?User $user): array 
    {
        // Usa seu Helper (limit padrão 10)
        $pagination = RequestHelper::getPagination($request, 10);
        $search = $pagination['q'];

        $result = $this->repo->findNearbyCommercials(
            $lat, 
            $lng, 
            (float)$radius, 
            $pagination['currentPage'], 
            $pagination['limitRows'], 
            $search,
            $user ? $user->getId() : null
        );

        if (empty($result['items'])) {
            return [
                'items' => [],
                'pagination' => array_merge($pagination, ['totalRows' => 0, 'totalPages' => 0])
            ];
        }

        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = (int) ceil($result['totalRows'] / $pagination['limitRows']);

        return [
            'items' => $result['items'],
            'pagination' => $pagination
        ];
    }
}