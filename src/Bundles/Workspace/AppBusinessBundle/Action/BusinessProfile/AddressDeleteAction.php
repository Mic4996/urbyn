<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile;

use App\Builder\Contracts\ActionInterface;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAddress;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\CommercialAddressService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Csrf\CsrfToken;

class AddressDeleteAction implements ActionInterface
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly FlashBagInterface $flashBag,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger,
        private readonly CommercialAddressService $addressService,
        private readonly CsrfTokenManagerInterface $csrfTokenManager
    ) {}

    public function execute(Request $request, array $options = []): Response
    {
        try {
            // Verificações
            $addressId = $this->validateAddressId($options);
            $commercialAccount = $this->businessContext->getCommercialAccount();
            $address = $this->findAndValidateAddress($commercialAccount, $addressId);

            $this->validateCsrfToken($request, $address);
            
            $this->addressService->delete($address);
            $this->flashBag->add(Toast::SUCCESS, "Endereço removido com sucesso.");
        } catch (UserFacingException $e) {
            $this->flashBag->add(Toast::ERROR, $e->getMessage());
        } catch (\Throwable $th) {
            $this->logger->error("Erro inesperado ao remover o endereço.", [
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
            ]);
            $this->flashBag->add(Toast::ERROR, "Erro inesperado ao remover o endereço.");
        }

        return new RedirectResponse($this->urlGenerator->generate('app_business.address'));
    }

    private function validateAddressId(array $options): int
    {
        $addressId = $options['addressId'] ?? null;
        if (!$addressId) {
            throw new UserFacingException("ID do endereço não fornecido.");
        }
        return (int) $addressId;
    }

    private function findAndValidateAddress($commercialAccount, int $addressId): CommercialAddress
    {
        if (!$commercialAccount) {
            throw new UserFacingException("Perfil comercial não encontrado.");
        }

        $address = $commercialAccount->getAddresses()->filter(
            fn(CommercialAddress $a) => $a->getId() === $addressId
        )->first();

        if (!$address) {
            throw new UserFacingException("Endereço não encontrado.");
        }
        return $address;
    }

    private function validateCsrfToken(Request $request, CommercialAddress $address): void
    {
        $submittedToken = $request->request->get('_token');
        $expectedTokenId = 'delete' . $address->getId();
        
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken($expectedTokenId, $submittedToken))) {
            throw new UserFacingException("Token de segurança inválido. Tente novamente.");
        }
    }
}