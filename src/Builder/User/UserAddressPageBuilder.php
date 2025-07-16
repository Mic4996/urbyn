<?php

namespace App\Builder\User;

use App\Builder\Contracts\PageBuilderInterface;
use App\DTO\User\AddressDTO;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Form\User\UserAddressFormType;
use App\Service\GeographicService;
use App\Service\User\AddressManager;
use App\Support\UI\Toast;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class UserAddressPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private AddressManager $addressManager,
        private Security $security,
        private UrlGeneratorInterface $urlGenerator,
        private FlashBagInterface $flashBag,
        private GeographicService $geographicService,
        private Environment $twig
    ) {}

    public function build(Request $request, array $options = []): array|Response
    {
        /** @var User $user */
        $user = $this->security->getUser();

        // Verifica se o endereço já existe ANTES de qualquer coisa.
        $existingAddress = $this->addressManager->getAddress($user);
        $isNewAddress = ($existingAddress === null);

        // Cria o DTO a partir do endereço existente ou um novo.
        $addressDto = AddressDTO::createFromEntity($existingAddress);

        $form = $this->formFactory->create(UserAddressFormType::class, $addressDto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Chama o serviço para salvar/atualizar.
                $this->addressManager->update($user, $addressDto);

                // Usa a flag para definir a mensagem correta.
                $message = $isNewAddress 
                    ? 'Endereço adicionado com sucesso!' 
                    : 'Endereço atualizado com sucesso!';
                
                $this->flashBag->add(Toast::SUCCESS, $message);
                // Redireciona de volta para a página principal do perfil
                return new RedirectResponse($this->urlGenerator->generate('app_profile_overview'));
            } catch(UserFacingException $e){
                $this->flashBag->add(Toast::ERROR, $e->getMessage());
                return new RedirectResponse($this->urlGenerator->generate('app_profile_address_edit'));
            } catch(UserFacingException $e){
                $this->flashBag->add(Toast::ERROR, "Ocorreu um erro ao salvar o seu endereço.");
                return new RedirectResponse($this->urlGenerator->generate('app_profile_address_edit'));
            }
        }
        
        // Renderiza a página
        $statesAndCitiesJson = json_encode($this->geographicService->options());
        return new Response($this->twig->render("user/address_form.html.twig",[
            'form' => $form->createView(),
            'statesAndCitiesJson' => $statesAndCitiesJson,
        ]));
    }
}