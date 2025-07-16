<?php

namespace App\Builder\User;

use App\Builder\Contracts\PageBuilderInterface;
use App\Form\Security\ConfirmActionFormType;
use App\Form\User\UserPictureFormType;
use App\Service\User\AddressManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class UserProfilePageBuilder implements PageBuilderInterface
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private Environment $twig,
        private Security $security,
        private AddressManager $addressManager
    ) {}

    public function build(Request $request, array $options = []): array|Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->security->getUser();

        if (!$user) {
            // A rota já está protegida, mas é uma boa prática verificar.
            throw new \LogicException('Não é possível construir a página de perfil sem um usuário logado.');
        }

        // Usa o AddressManager para buscar o endereço descriptografado.
        $address = $this->addressManager->getAddress($user);

        // Cria os outros formulários que a página precisa
        $pictureForm = $this->formFactory->create(UserPictureFormType::class);
        $passwordRequestForm = $this->formFactory->create(ConfirmActionFormType::class);

        // Passa todas as variáveis necessárias para o template.
        return new Response($this->twig->render("user/profile.html.twig",[
            'pictureForm' => $pictureForm->createView(),
            'passwordRequestForm' => $passwordRequestForm->createView(),
            'address' => $address
        ]));
    }
}
