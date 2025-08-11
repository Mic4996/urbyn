<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile;

use App\Builder\Contracts\ActionInterface;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessProfileFormType;
use App\Support\UI\Toast;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;

class ProfileUpdateAction implements ActionInterface
{
    public function __construct(
        private readonly FlashBagInterface $flashBag,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger,
        private readonly FormFactoryInterface $formFactory,
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * @param Request $request
     * @param CommercialAccount $commercialAccount
     * @return FormInterface
     */
    public function getForm(Request $request, CommercialAccount $commercialAccount): FormInterface
    {
        $form = $this->formFactory->create(BusinessProfileFormType::class, $commercialAccount);
        $form->handleRequest($request);
        return $form;
    }

    public function execute(Request $request, array $options = []): Response
    {
        $form = $options['form'];
        $commercialAccount = $options['commercial_account'];

       /*  // Obter o id do drawer do form se existir
        $drawer = $request->request->get('drawer_id', null);
        $drawerParam = [];
        if($drawer !== null){
            $drawerParam['drawer'] = $drawer;
        } */

        try {
            $this->update($form, $commercialAccount);
            $this->flashBag->add(Toast::SUCCESS, "Perfil atualizado com sucesso!");
        } catch (UserFacingException $e) {
            $this->flashBag->add(Toast::ERROR, $e->getMessage());
        } catch (\Throwable $th) {
            $this->flashBag->add(Toast::ERROR, "Erro inesperado ao atualizar o perfil.");
        }

        // Com parametros para abrir o drawer
        return new RedirectResponse($this->urlGenerator->generate('app_business.workspace', /* $drawerParam */));
    }

    /**
     * Atualiza os dados de um perfil comercial.
     *
     * @param FormInterface $form O formulário com os dados a serem atualizados.
     * @param CommercialAccount $commercialAccount O perfil comercial a ser atualizado.
     * @throws UserFacingException Em caso de erro na lógica de negócio.
     * @throws \Throwable Em caso de erro inesperado.
     */
    private function update(FormInterface $form, CommercialAccount $commercialAccount): void
    {
        try {
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($form, $commercialAccount) {
                
                // Adicionar os dados do form ao objeto CommercialAccount
                $commercialAccount->setName($form->get('name')->getData())
                    ->setSlogan($form->get('slogan')->getData())
                    ->setCategory($form->get('category')->getData())
                    ->setSubcategory($form->get('subcategory')->getData());

                // O Doctrine fará as atualizações necessárias
                $em->persist($commercialAccount);
            });
        } catch (\Throwable $th) {
            if ($th instanceof UserFacingException) {
                throw $th;
            }
            $this->logger->error("Algo deu errado, não foi possível atualizar o perfil de negócio.", [
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
            ]);
            throw new UserFacingException("Algo deu errado, não foi possível atualizar o perfil de negócio.");
        }
    }

}
