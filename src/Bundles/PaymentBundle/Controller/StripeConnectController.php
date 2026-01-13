<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
use App\Bundles\PaymentBundle\DTO\StripeConnectManualDTO;
use App\Bundles\PaymentBundle\Entity\StripeConnectAccount;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Form\GatewayPaymentMethodsType;
use App\Bundles\PaymentBundle\Form\SaveSecurityPinType;
use App\Bundles\PaymentBundle\Form\StripeConnectCancelType;
use App\Bundles\PaymentBundle\Form\StripeConnectDisconnectType;
use App\Bundles\PaymentBundle\Form\StripeConnectManualType;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ConnectAccountService;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Exception\UserFacingException;
use App\Provider\WorkspaceProfileProvider;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/stripe/connect', name: 'stripe_connect.')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class StripeConnectController extends AbstractController
{
    private ?WorkspaceProfileInterface $profile = null;
    private ?string $workspaceUrl = null;

    public function __construct(
        private readonly ConnectAccountService $connectService,
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly NotificationService $notificationService,
        private readonly PaymentGatewayRegistry $gatewayRegistry,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
    ) {
        $this->profile = $this->workspaceProfileProvider->getProfile();
        if (!$this->profile) {
            throw $this->createNotFoundException('Workspace profile not found.');
        }
        $this->workspaceUrl = $this->workspaceProfileProvider->getWorkspaceUrl();
        if (!$this->workspaceUrl) {
            throw $this->createNotFoundException('Workspace URL not found.');
        }
    }

    /**
     * Gera o link de onboarding do Stripe Connect e redireciona o usuário.
     */
    #[Route(path: '/onboarding', name: 'onboarding', methods: ['GET'])]
    public function onboarding(Request $request): Response
    {
        try {
            // Obter os valores codificados da query string.
            $refreshUrlParam = $request->query->getString('refresh_url');
            $returnUrlParam = $request->query->getString('return_url');

            // Validar se os parâmetros foram fornecidos.
            if (empty($refreshUrlParam) || empty($returnUrlParam)) {
                $this->logger->error('[PaymentBundle] refresh_url ou return_url não fornecidos para o onboarding do Stripe.', [
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Parâmetros de redirecionamento ausentes para o onboarding do Stripe.');
                return $this->redirect($this->workspaceUrl);
            }
            
            // Decodificar as rotas
            $refreshUrl = urldecode($refreshUrlParam);
            $returnUrl = urldecode($returnUrlParam);
            if (!filter_var($refreshUrl, FILTER_VALIDATE_URL) || !filter_var($returnUrl, FILTER_VALIDATE_URL)) {
                $this->logger->error('[PaymentBundle] URLs de retorno inválidas após decodificação.', [
                    'refresh_url_decoded' => $refreshUrl,
                    'return_url_decoded' => $returnUrl,
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'URLs de redirecionamento fornecidas são inválidas.');
                return $this->redirect($this->workspaceUrl);
            }

            $onboardingUrl = $this->connectService->createOnboardingLink(
                $this->profile, $refreshUrl, $returnUrl
            );

            if (!$onboardingUrl) {
                $this->addFlash(Toast::ERROR, 'Não foi possível gerar o link de onboarding do Stripe.');
                return $this->redirect($this->workspaceUrl);
            }

            return new RedirectResponse($onboardingUrl);
        
        } catch (UserFacingException $e) {
            $this->logger->warning('[PaymentBundle] Erro ao gerar link de onboarding do Stripe', [
                'exception' => $e,
                'workspace_profile' => $this->profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, $e->getMessage());
            return $this->redirect($this->workspaceUrl);
        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro ao gerar link de onboarding do Stripe', [
                'exception' => $e,
                'worksapce_profile' => $this->profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao tentar iniciar a configuração da sua conta de pagamentos.');
            return $this->redirect($this->workspaceUrl);
        }
    }

    /**
     * Gera o link para acessar o Express Dashboard do Stripe Connect
     */
    #[Route(path: '/login-express-dashboard', name: 'login_link', methods: ['GET'])]
    public function loginLink(): Response
    {
        try {

            $updateUrl = $this->connectService->createLoginLink(
                $this->profile
            );

            if (!$updateUrl) {
                $this->addFlash(Toast::ERROR, 'Não foi possível gerar o link de login do Express Dashboard do Stripe.');
                return $this->redirect($this->workspaceUrl);
            }

            return new RedirectResponse($updateUrl);
        
        } catch (UserFacingException $e) {
            $this->logger->warning('[PaymentBundle] Erro ao gerar link de login do Express Dashboard do Stripe.', [
                'exception' => $e,
                'workspace_profile' => $this->profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, $e->getMessage());
            return $this->redirect($this->workspaceUrl);
        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro fatal ao gerar link de login do Express Dashboard do Stripe.', [
                'exception' => $e,
                'worksapce_profile' => $this->profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar iniciar o acesso ao painel de controle da sua conta de pagamentos.');
            return $this->redirect($this->workspaceUrl);
        }
    }

    #[Route(path: '/account-stripe/refresh', name: 'account_stripe_refresh', methods: ['GET'])]
    public function accountStripeRefresh(Request $request): Response {

        // Obter os valores codificados da query string.
        $redirectUrlParam = $request->query->getString('redirect_url');
        // Validar se os parâmetros foram fornecidos.
        if (empty($redirectUrlParam)) {
            $this->logger->error('[PaymentBundle] redirect_url não fornecido para o refresh da conta Stripe.', [
                'workspace_profile' => $this->profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'Parâmetros de redirecionamento ausentes para o refresh da conta Stripe.');
            return $this->redirect($this->workspaceUrl);
        }
        
        // Decodificar as rotas
        $redirectUrl = urldecode($redirectUrlParam);
        if (!filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            $this->logger->error('[PaymentBundle] URLs de retorno do refresh de conta inválidas após decodificação.', [
                'redirect_url_decoded' => $redirectUrl,
                'workspace_profile' => $this->profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'URLs de redirecionamento fornecidas são inválidas.');
            return $this->redirect($this->workspaceUrl);
        }

        $localAccount = $this->profile->getStripeConnectAccount();
        if (!$localAccount) {
            $this->addFlash(Toast::WARNING, 'Você precisa primeiro iniciar a conexão com sua conta Stripe.');
            return $this->redirect($redirectUrl);
        }

        try {
            $wasUpdated = $this->connectService->syncAccountStatus($localAccount);
            
            if ($wasUpdated) {
                $this->addFlash(Toast::SUCCESS, 'Conta Stripe atualizada com sucesso! Verifique seu novo status.');
            } else {
                $this->addFlash(Toast::INFO, 'Sua conta Stripe já está atualizada!');
            }
        } catch (\Throwable $e) {
            $this->logger->error('[StripeRefresh] Falha ao sincronizar conta', ['error' => $e->getMessage()]);
            // Mensagem de erro mais apropriada
            $this->addFlash(Toast::ERROR, 'Não foi possível comunicar com o Stripe. Tente novamente.');
        }

        return $this->redirect($redirectUrl);
    }

    /**
     * Desconecta permanentemente a conta Stripe do perfil do Workspace.
     * * Isso revoga as credenciais de acesso no Stripe e marca a conta 
     * localmente como desconectada.
     */
    #[Route(path: '/disconnect', name: 'disconnect', methods: ['POST'])]
    public function disconnectAccount(Request $request): Response
    {
        $localAccount = $this->profile->getStripeConnectAccount();

        if (!$localAccount) {
            $this->addFlash(Toast::WARNING, 'Nenhuma conta Stripe conectada para desconectar.');
            return $this->redirect($this->workspaceUrl);
        }

        /** @var \App\Bundles\PaymentBundle\Entity\PaymentMethodSetting|null $paymentMethodSetting */
        $paymentMethodSetting = $this->profile->getPaymentMethodSetting();

        // Criar o Formulário dedicado para a desconexão (apenas para CSRF)
        // Não precisamos de um DTO, pois ele só contém o token de segurança.
        $form = $this->createForm(StripeConnectDisconnectType::class);

        // Lidar com a requisição
        $form->handleRequest($request);

        // Validar Submissão e CSRF (o isValid() faz a checagem do token)
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->connectService->disconnectAccount($localAccount, $paymentMethodSetting);
                $this->addFlash(Toast::SUCCESS, 'A conta Stripe foi desconectada com sucesso.');
            } catch (UserFacingException $e) {
                $this->logger->warning('[StripeConnect] Falha ao desconectar conta: ' . $e->getMessage(), [
                    'exception' => $e,
                    'workspace_profile' => $this->profile->getId(),
                ]);

                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('[StripeConnect] Erro fatal ao desconectar conta.', [
                    'exception' => $e,
                    'worksapce_profile' => $this->profile->getId(),
                ]);

                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar desconectar a conta de pagamentos.');
            }
        } else {
            // Tratamento de falha de validação (Geralmente falha CSRF)
            $this->logger->error('[StripeConnect] Formulário de desconexão submetido inválido (CSRF?).', [
                'workspace_profile' => $this->profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'Falha de segurança na desconexão. Por favor, tente novamente.');
        }
        return $this->redirect($this->workspaceUrl);
    }

    /**
     * Cancela e remove a conta Stripe localmente quando o onboarding está pendente
     * e os detalhes da conta ainda não foram submetidos (conta 'incompleta').
     */
    #[Route(path: '/cancel-onboarding', name: 'cancel_onboarding', methods: ['POST'])]
    public function cancelOnboarding(Request $request): Response
    {
        /** @var StripeConnectAccount|null $localAccount */
        $localAccount = $this->profile->getStripeConnectAccount();

        if (!$localAccount) {
            $this->addFlash(Toast::WARNING, 'Nenhuma conta Stripe pendente para cancelar.');
            return $this->redirect($this->workspaceUrl);
        }

        // Verificação de Status: A conta DEVE estar pendente para ser cancelada assim.
        if (!$localAccount->isPending()) {
            $this->addFlash(Toast::ERROR, 'Esta conta não está no estado de Onboarding Pendente e não pode ser cancelada desta forma.');
            return $this->redirect($this->workspaceUrl);
        }
        
        // Criar e validar o Formulário (CSRF)
        $form = $this->createForm(StripeConnectCancelType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Serviço: Remove localmente e, opcionalmente, verifica se o Stripe está vazio.
                $this->connectService->cancelOnboarding($localAccount);

                $this->addFlash(Toast::SUCCESS, 'O processo de conexão foi cancelado. Você pode recomeçar a qualquer momento.');
                
            } catch (UserFacingException $e) {
                $this->logger->warning('[StripeConnect] Falha ao cancelar onboarding: ' . $e->getMessage(), [
                    'exception' => $e,
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('[StripeConnect] Erro fatal ao cancelar onboarding.', [
                    'exception' => $e,
                    'worksapce_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar cancelar a conexão de pagamentos.');
            }
        } else {
            // Falha de validação (CSRF)
            $this->addFlash(Toast::ERROR, 'Falha de segurança no cancelamento. Por favor, tente novamente.');
        }

        return $this->redirect($this->workspaceUrl);
    }

    /**
     * Processa a conexão ou reconexão manual da conta Stripe usando o ID da Conta e o PIN de segurança.
     */
    #[Route(path: '/manual-connect', name: 'manual_connect', methods: ['POST'])]
    public function manualConnect(Request $request): Response
    {
        // O DTO mapeará accountId e securityPin
        $dto = new StripeConnectManualDTO(); 
        
        // Configura o formulário com a opção de requerer o Account ID, pois é uma conexão manual completa.
        $form = $this->createForm(StripeConnectManualType::class, $dto, [
            'require_account_id' => true,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Tenta conectar ou reconectar a conta usando o ID e o PIN fornecidos.
                // O service ConnectAccountService precisará de um novo método: handleManualConnect.
                $this->connectService->handleManualConnect(
                    $this->profile, 
                    $dto->accountId, 
                    $dto->securityPin
                );

                $this->addFlash(Toast::SUCCESS, 'Conta Stripe conectada e PIN de segurança configurado com sucesso!');

            } catch (UserFacingException $e) {
                $this->logger->warning('[StripeConnect] Falha na conexão manual: ' . $e->getMessage(), [
                    'account_id_attempt' => $dto->accountId,
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, $e->getMessage());
                
            } catch (\Throwable $e) {
                $this->logger->error('[StripeConnect] Erro fatal na conexão manual.', [
                    'account_id_attempt' => $dto->accountId,
                    'exception' => $e,
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar conectar sua conta Stripe manualmente.');
            }
        } else {
            // Se o formulário falhar (CSRF ou validação de campo), o form_errors() no Twig irá mostrar a mensagem.
            // Para feedback no topo, podemos adicionar um flash genérico.
            $this->addFlash(Toast::ERROR, 'Verifique os dados fornecidos e tente novamente.');
        }
        return $this->redirect($this->workspaceUrl);
    }

    #[Route(path: '/save-security-pin', name: 'save_security_pin', methods: ['POST'])]
    public function saveSecurityPin(Request $request): Response
    {
        // Criar o formulário para salvar o PIN de segurança
        $form = $this->createForm(SaveSecurityPinType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $securityPin = $data['securityPin'] ?? null;

            try {
                $localAccount = $this->profile->getStripeConnectAccount();
                if (!$localAccount) {
                    throw new UserFacingException('Nenhuma conta Stripe conectada para definir o PIN de segurança.');
                }

                $this->connectService->setSecurityPin($localAccount, $securityPin);
                $this->addFlash(Toast::SUCCESS, 'PIN de segurança salvo com sucesso!');

            } catch (UserFacingException $e) {
                $this->logger->warning('[StripeConnect] Falha ao salvar PIN de segurança: ' . $e->getMessage(), [
                    'exception' => $e,
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('[StripeConnect] Erro fatal ao salvar PIN de segurança.', [
                    'exception' => $e,
                    'worksapce_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar salvar o PIN de segurança.');
            }
        } else {
            // Falha de validação (CSRF ou campo inválido)
            $this->addFlash(Toast::ERROR, 'Falha ao salvar o PIN de segurança. Verifique os dados e tente novamente.');
        }

        return $this->redirect($this->workspaceUrl);
    }

    #[Route('/update-methods/{id}', name: 'update_methods', methods: ['POST'])]
    public function updateMethods(
        Request $request, 
        StripeConnectAccount $account,
        PaymentConfigurationGuard $guard
    ): Response {
        
        // Verifica se as configurações estão travadas por causa de pedidos pendentes
        if ($guard->isConfigurationLocked($account->getProfile())) {
            $this->addFlash(Toast::ERROR, 'Não é possível alterar os métodos agora. Existem pedidos pendentes de pagamento usando o Stripe.');
            return $this->redirect($this->urlResolver->resolveRoute('gateway.index', ['workspace_profile_id' => $account->getProfile()->getId()]));
        }

        // Capturamos o estado inicial antes do formulário alterar a entidade
        $wasAlreadySilent = !$account->isAllowPix() && 
                            !$account->isAllowCreditCard() && 
                            !$account->isAllowTicket();

        $gatewayConfig = $this->gatewayRegistry->get(Gateway::STRIPE->value);
        $form = $this->createForm(GatewayPaymentMethodsType::class, $account, [
            'gateway_config' => $gatewayConfig,
        ]);

        $form->handleRequest($request);

        // Url de retorno
        $returnUrl = $this->urlResolver->resolveRoute('gateway.index', ['workspace_profile_id' => $account->getProfile()->getId()]) ?? $this->workspaceUrl;

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();

            // Verificamos o novo estado
            $isSilentNow = !$account->isAllowPix() && 
                           !$account->isAllowCreditCard() && 
                           !$account->isAllowTicket();

            // Só notifica se ACABOU de ficar silencioso (mudança de estado)
            if ($isSilentNow && !$wasAlreadySilent) {
                $this->notificationService->notifyWorkspace(
                    $account->getProfile()->getId(),
                    'Gateway Stripe sem métodos ativos',
                    'Atenção: A conta ' . $account->getEmail() . ' está sem métodos de pagamento ativos no checkout.',
                    Notification::TYPE_WARNING,
                    $returnUrl
                );
            }
            
            $this->addFlash(Toast::SUCCESS, 'Preferências do Stripe atualizadas.');
        }

        return $this->redirect($this->urlResolver->resolveRoute('gateway.index', ['workspace_profile_id' => $account->getProfile()->getId()]) ?? $this->workspaceUrl);
    }
}
