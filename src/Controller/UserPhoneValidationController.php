<?php

namespace App\Controller;

use App\Bundles\Core\Dto\Platform\Messaging\WhatsAppVerificationDto;
use App\Bundles\Core\Enum\Platform\Messaging\WhatsAppStatus;
use App\Bundles\Core\Form\Platform\PhoneFormType;
use App\Bundles\Core\Service\Platform\Messaging\WhatsAppService;
use App\Bundles\Core\Service\Platform\Validation\PhoneValidator;
use App\Entity\ExternalId;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Helper\RedirectHelper;
use App\Repository\ExternalIdRepository;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/user/phone-validation', name: 'app_user.phone_validation.')]
#[IsGranted('ROLE_USER')]
class UserPhoneValidationController extends AbstractController
{
    public function __construct(
        private readonly ExternalIdRepository $externalIdRepo,
        private readonly RedirectHelper $redirectHelper,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route('/send-code', name: 'send_code', methods: ['POST'])]
    public function sendCode(
        Request $request, 
        PhoneValidator $phoneValidator, 
        WhatsAppService $whatsAppService,
        #[Target('whatsapp_verification.limiter')]
        RateLimiterFactoryInterface $rateLimiter,
        EntityManagerInterface $em
    ): Response {

        // Salva a URL de redirecionamento, se houver
        $this->redirectHelper->save($request);

        /** @var User $user */
        $user = $this->getUser();
        $dto = new WhatsAppVerificationDto();
        $dto->setStatus($user->getPhoneStatus());
        $form = $this->createForm(PhoneFormType::class, $dto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cleanPhone = $dto->getPhone();

            // verificar se e o msm numero
            if ($user->getPhone() === $cleanPhone) {
                // Se o número for o mesmo e já estiver verificado, não faz nada
                if ($user->getPhoneStatus()->isVerified()) {
                    $this->addFlash(Toast::INFO, 'Este número já está verificado.');
                    return $this->redirectToRoute('app_user.profile');
                }
            }

            try {

                $limiter = $rateLimiter->create($user->getUserIdentifier());
                if (false === $limiter->consume()->isAccepted()) {
                    throw new UserFacingException('Muitas solicitações. Por favor, aguarde alguns minutos antes de tentar novamente.');
                }

                // Validação NumVerify
                if (!$phoneValidator->isValid($cleanPhone)) {
                    throw new UserFacingException('O número informado não é um celular válido.');
                }

                // Geração do código de 6 dígitos
                $verificationCode = (string) random_int(100000, 999990);

                // Envio via WhatsApp (Meta API)
                $whatsAppService->sendVerificationCode($cleanPhone, $verificationCode);

                // Obter codego
                $whatsappCode = $this->getWhatsAppCode($user);
                if (!$whatsappCode) {
                    // Cria um novo
                    $whatsappCode = new ExternalId(ExternalId::PROVIDER_WHATSAPP_CODE, $verificationCode);
                    $whatsappCode->setUser($user);
                    $em->persist($whatsappCode);
                }else{
                    // Atualiza o existente com o novo código e nova data
                    $whatsappCode->setIdentifier($verificationCode);
                    $whatsappCode->updateSyncDate();
                }

                // Atualiza o Usuário
                $user->setPhone($cleanPhone);
                $user->setPhoneStatus(WhatsAppStatus::CODE_SENT);

                $em->flush();

                $this->addFlash(Toast::SUCCESS, 'Código enviado para o seu WhatsApp!');

            } catch (UserFacingException $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Exception $e) {
                $this->logger->error('Erro no fluxo de WhatsApp', ['error' => $e->getMessage()]);
                $this->addFlash(Toast::ERROR, 'Não conseguimos enviar o código agora. Tente novamente em breve.');
            }
        }else{
            $this->addFlash(Toast::ERROR, 'Não conseguimos enviar o código agora. Tente novamente.');
        }

        return $this->redirectToRoute('app_user.profile');
    }

    private function getWhatsAppCode(User $user): ?ExternalId
    {
        return $this->externalIdRepo->findOneBy([
            'user' => $user,
            'provider' => ExternalId::PROVIDER_WHATSAPP_CODE
        ]);
    }

    /**
     * Valida o código digitado pelo usuário 
     */
    #[Route('/verify-code', name: 'verify_code', methods: ['POST'])]
    public function verifyCode(
        Request $request,
        EntityManagerInterface $em
    ): Response {

        /** @var User $user */
        $user = $this->getUser();
        $dto = new WhatsAppVerificationDto();
        $dto->setStatus($user->getPhoneStatus());
        
        // Criamos o form passando o status CODE_SENT para validar o campo do código
        $form = $this->createForm(PhoneFormType::class, $dto, [
            'status' => WhatsAppStatus::CODE_SENT 
        ]);
        
        $form->handleRequest($request);

        $success = false;
        if ($form->isSubmitted() && $form->isValid()) {
            $externalId = $this->getWhatsAppCode($user);
            $inputCode = $dto->getVerificationCode();

            // Verifica se passou de 10 minutos
            if ($externalId->isExpired(10)) {

                // Retornar ao status inicial
                $user->setPhoneStatus(WhatsAppStatus::PENDING);

                // Remover codego
                $em->remove($externalId);
                $em->flush();
                $this->addFlash(Toast::ERROR, 'O código expirou. Por favor, solicite um novo.');
                return $this->redirectToRoute('app_user.profile');
            }

            // Verifica se o código existe e é igual ao salvo na ExternalId
            if ($externalId && $externalId->getIdentifier() === $inputCode) {
                
                // Sucesso: Atualiza status do usuário
                $user->setPhoneStatus(WhatsAppStatus::VERIFIED);
                
                // Limpa o código do banco (não é mais necessário)
                $em->remove($externalId);
                $em->flush();

                $this->addFlash(Toast::SUCCESS, 'WhatsApp verificado com sucesso!');
                $success = true;
            } else {
                $this->addFlash(Toast::ERROR, 'Código de verificação inválido ou expirado.');
            }
        }else{
            $errorMessage = $form->getErrors(true)->current()->getMessage();
            $this->addFlash(Toast::ERROR, $errorMessage);
        }

        if ($success && $this->redirectHelper->hasRedirect()) {
            $redirectUrl = $this->redirectHelper->consume();
            if ($redirectUrl !== null) {
                return $this->redirect($redirectUrl);
            }
        }

        return $this->redirectToRoute('app_user.profile');
    }

    /**
     * Permite ao usuário cancelar o processo e voltar para PENDING [cite: 2025-08-17]
     */
    #[Route('/reset', name: 'reset', methods: ['GET'])]
    public function reset(EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $externalId = $this->getWhatsAppCode($user);
        if ($externalId) {
            $em->remove($externalId);
        }

        if (!$user->getPhoneStatus()->isPending()) {

            // Status inicial
            $user->setPhoneStatus(WhatsAppStatus::PENDING);
            $em->flush();
        }

        $this->addFlash(Toast::INFO, 'Processo de verificação reiniciado.');
        
        return $this->redirectToRoute('app_user.profile');
    }
}