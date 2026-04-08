<?php

namespace App\Controller\Security;

use App\Entity\User;
use App\Form\Security\RegisterFormType;
use App\Security\Exception\EmailAlreadyInUseException;
use App\Security\Resolver\EmailPasswordUserResolver;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class CreateUserAccountController extends AbstractController
{
    use TargetPathTrait;

    #[Route("/register", name: "app_register", methods: ["GET", "POST"])]
    public function register(
        Request $request,
        EmailPasswordUserResolver $emailPasswordUserResolver
    ): Response {

        $targetPath = $this->getTargetPath($request->getSession(), 'main');
        $form = $this->createForm(RegisterFormType::class, null, [
            "urlRedirect" => $request->query->get('redirect') ?? $targetPath
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    $user = $this->handleFormSubmission($form, $emailPasswordUserResolver);
                    $this->addFlash(Toast::SUCCESS, "Conta criada com sucesso! Você pode fazer login agora, " . $user->getFirstName() . ".");
                    return $this->redirectToRoute('app_login');
                } catch (EmailAlreadyInUseException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                } catch (\Throwable $th) {
                    $this->addFlash(Toast::ERROR, 'Erro ao criar sua conta. Por favor, tente novamente mais tarde.');
                }
                return $this->redirectToRoute('app_register');
            } else {
                $this->addFlash(Toast::ERROR, 'Algo deu errado. Por favor, tente novamente.');
            }
        }

        return $this->render('security/register.html.twig', [
            "form" => $form->createView()
        ]);
    }

    private function handleFormSubmission(FormInterface $form, EmailPasswordUserResolver $emailPasswordUserResolver): User
    {
        $email = $form->get('email')->getData();
        $firstName = $form->get('firstName')->getData();
        $lastName = $form->get('lastName')->getData();
        $plainPassword = $form->get('password')->getData();

        $user = $emailPasswordUserResolver->resolve(
            $email,
            $firstName,
            $lastName,
            $plainPassword
        );

        return $user;
    }
}
