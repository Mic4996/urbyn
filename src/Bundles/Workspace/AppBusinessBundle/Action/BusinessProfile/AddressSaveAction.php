<?php

// src/Bundles/Workspace/AppBusinessBundle/Action/BusinessProfile/AddressSaveAction.php

namespace App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile;

use App\Builder\Contracts\ActionInterface;
use App\Bundles\Workspace\AppBusinessBundle\DTO\AddressDTO;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAddress;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\CommercialAddressService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class AddressSaveAction implements ActionInterface
{
    public function __construct(
        private readonly CommercialAddressService $addressService,
        private readonly FlashBagInterface $flashBag,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger
    ) {}

    public function execute(Request $request, array $options = []): Response
    {
        /** @var FormInterface $form */
        $form = $options['form'];
        /** @var CommercialAccount $account */
        $account = $options['account'];
        /** @var CommercialAddress|null $address */
        $address = $options['address'] ?? null;
        
        $actionType = $address ? 'edit' : 'add';

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var AddressDTO $addressDTO */
                $addressDTO = $form->getData();
                $this->addressService->save($addressDTO, $account, $address);
                $this->flashBag->add(Toast::SUCCESS, sprintf("Endereço %s com sucesso.", $actionType === 'add' ? 'adicionado' : 'atualizado'));
            } catch (UserFacingException $ufe) {
                $this->flashBag->add(Toast::ERROR, $ufe->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error("Erro ao {$actionType} endereço.", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
                $this->flashBag->add(Toast::ERROR, "Algo deu errado, não foi possível {$actionType} o endereço.");
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            $errors = $form->getErrors(true);
            foreach ($errors as $error) {
                $this->flashBag->add(Toast::ERROR, $error->getMessage());
            }
            $this->logger->error("Formulário de {$actionType} endereço inválido.", ['errors' => $errors]);
        }

        return new RedirectResponse($this->urlGenerator->generate('app_business.address'));
    }
}