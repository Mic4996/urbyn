<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Entity\User;
use App\Provider\UserProvider;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class BillingPortalService
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly UserProvider $userProvider,
        private readonly UrlGeneratorInterface $router,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    /**
     * Cria a URL do portal de faturamento para um usuário.
     *
     * @param User $user
     * @param string $returnRoute Nome da rota de retorno após sair do portal
     * @return string|null URL do portal ou null em caso de erro
     */
    public function generatePortalUrl(User $user, string $returnRoute): ?string
    {
        $customerId = $this->userProvider->getExternalId('stripe_customer_id');

        if (!$customerId) {
            $this->logger->error(sprintf(
                'Usuário %d (%s) não possui Customer ID Stripe associado.',
                $user->getId(),
                $user->getEmail()
            ));
            return null;
        }

        $returnUrl = $this->router->generate($returnRoute, [], UrlGeneratorInterface::ABSOLUTE_URL);

        try {
            $session = $this->stripeClient->billingPortal->sessions->create([
                'customer' => $customerId,
                'return_url' => $returnUrl,
            ]);

            $this->logger->info(sprintf(
                'Sessão do portal de faturamento criada para usuário %d (%s).',
                $user->getId(),
                $user->getEmail()
            ));

            return $session->url ?? null;
        } catch (ApiErrorException $e) {
            $this->logger->error('Erro Stripe API ao criar portal de faturamento.', [
                'customer_id' => $customerId,
                'exception' => $e->getMessage(),
                'stripe_code' => $e->getStripeCode(),
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Erro inesperado ao criar portal de faturamento.', [
                'customer_id' => $customerId,
                'exception' => $e->getMessage(),
            ]);
        }

        return null;
    }
}
