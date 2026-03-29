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
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\PaymentBundle\Form\StripeConnectAccountType;
use App\Bundles\PaymentBundle\Service\CustomerService;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Finder\Exception\AccessDeniedException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/stripe/connect', name: 'stripe_connect.')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class StripeConnectController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly ConnectAccountService $connectService,
        private readonly NotificationService $notificationService,
        private readonly PaymentGatewayRegistry $gatewayRegistry,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly CustomerService $customerService,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Gera o link de onboarding do Stripe Connect e redireciona o usuário.
     */
    #[Route(path: '/onboarding', name: 'onboarding', methods: ['GET'])]
    public function onboarding(Request $request): Response
    {
        // Define o destino de retorno dinâmico para erros ou cancelamentos
        $fallbackUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);
        $profile = $this->workspace($this->wsProvider, $this->subProvider);

        try {
            $refreshUrlParam = $request->query->getString('refresh_url');
            $returnUrlParam = $request->query->getString('return_url');

            // Validação de presença
            if (empty($refreshUrlParam) || empty($returnUrlParam)) {
                throw new \InvalidArgumentException('Parâmetros de redirecionamento ausentes.');
            }

            $refreshUrl = urldecode($refreshUrlParam);
            $returnUrl = urldecode($returnUrlParam);

            // Validação de formato
            if (!filter_var($refreshUrl, FILTER_VALIDATE_URL) || !filter_var($returnUrl, FILTER_VALIDATE_URL)) {
                throw new \InvalidArgumentException('URLs de redirecionamento inválidas.');
            }

            $onboardingUrl = $this->connectService->createOnboardingLink(
                $profile, 
                $refreshUrl, 
                $returnUrl
            );

            if ($onboardingUrl) {
                return new RedirectResponse($onboardingUrl);
            }

            $this->addFlash(Toast::ERROR, 'Não foi possível gerar o link de onboarding do Stripe.');

        } catch (UserFacingException|\InvalidArgumentException $e) {
            $this->logger->warning('[PaymentBundle] Falha controlada no onboarding Stripe.', [
                'message' => $e->getMessage(),
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, $e->getMessage());

        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro crítico no onboarding Stripe.', [
                'exception' => $e,
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'Erro ao iniciar configuração da conta de pagamentos.');
        }

        // Retorna sempre para o gateway index em caso de falha
        return $this->redirect($fallbackUrl);
    }

    /**
     * Gera o link para acessar o Express Dashboard do Stripe Connect
     */
    #[Route(path: '/login-express-dashboard', name: 'login_link', methods: ['GET'])]
    public function loginLink(): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $workspaceUrl = $this->workspaceUrl($this->wsProvider);

        try {

            $updateUrl = $this->connectService->createLoginLink(
                $profile
            );

            if (!$updateUrl) {
                $this->addFlash(Toast::ERROR, 'Não foi possível gerar o link de login do Express Dashboard do Stripe.');
                return $this->redirect($workspaceUrl);
            }

            return new RedirectResponse($updateUrl);
        
        } catch (UserFacingException $e) {
            $this->logger->warning('[PaymentBundle] Erro ao gerar link de login do Express Dashboard do Stripe.', [
                'exception' => $e,
                'workspace_profile' => $profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, $e->getMessage());
            return $this->redirect($workspaceUrl);
        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro fatal ao gerar link de login do Express Dashboard do Stripe.', [
                'exception' => $e,
                'worksapce_profile' => $profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar iniciar o acesso ao painel de controle da sua conta de pagamentos.');
            return $this->redirect($workspaceUrl);
        }
    }

    /**
     * Sincroniza o status da conta Stripe (Refresh).
     */
    #[Route(path: '/account-stripe/refresh', name: 'account_stripe_refresh', methods: ['GET'])]
    public function accountStripeRefresh(): Response 
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        // Define o destino fixo baseado no gateway index do workspace
        $returnUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);

        $localAccount = $profile->getConnectedAccountByGateway(Gateway::STRIPE);

        // Validação de existência da conta local
        if (!$localAccount) {
            $this->addFlash(Toast::WARNING, 'Você precisa primeiro iniciar a conexão com sua conta Stripe.');
            return $this->redirect($returnUrl);
        }

        try {
            // Sincronização com a API do Stripe
            $wasUpdated = $this->connectService->syncAccountStatus($localAccount);
            
            if ($wasUpdated) {
                $this->addFlash(Toast::SUCCESS, 'Conta Stripe atualizada com sucesso! Verifique seu novo status.');
            } else {
                $this->addFlash(Toast::INFO, 'Sua conta Stripe já está atualizada!');
            }

        } catch (UserFacingException $e) {
            $this->logger->warning('[StripeRefresh] Falha controlada ao sincronizar conta.', [
                'message' => $e->getMessage(),
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, $e->getMessage());

        } catch (\Throwable $e) {
            $this->logger->error('[StripeRefresh] Falha crítica ao sincronizar conta.', [
                'exception' => $e,
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'Não foi possível comunicar com o Stripe no momento.');
        }

        // Retorno único para o contexto do gateway
        return $this->redirect($returnUrl);
    }

    /**
     * Desconecta permanentemente a conta Stripe do perfil do Workspace.
     */
    #[Route(path: '/disconnect', name: 'disconnect', methods: ['POST'])]
    public function disconnectAccount(Request $request, PaymentConfigurationGuard $paymentGuard): Response
    {
        // Define o destino de retorno (Gateway Index)
        $returnUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);

        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $localAccount = $profile->getConnectedAccountByGateway(Gateway::STRIPE);

        // Validação de existência
        if (!$localAccount) {
            $this->addFlash(Toast::WARNING, 'Nenhuma conta Stripe conectada para desconectar.');
            return $this->redirect($returnUrl);
        }

        if ($paymentGuard->isFlowLocked($profile, PaymentFlow::ONLINE)) {
            $this->addFlash(Toast::ERROR, 'Não é possível desconectar a conta enquanto houver pedidos pendentes.');
            return $this->redirect($returnUrl);
        }
        
        $form = $this->createForm(StripeConnectDisconnectType::class);
        $form->handleRequest($request);

        // Processamento do Formulário e Lógica de Negócio
        try {
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new \RuntimeException('Falha de segurança na desconexão (CSRF). Por favor, tente novamente.');
            }

            $this->connectService->disconnectAccount($localAccount);
            $this->addFlash(Toast::SUCCESS, 'A conta Stripe foi desconectada com sucesso.');

        } catch (UserFacingException|\RuntimeException $e) {
            $this->logger->warning('[StripeConnect] Falha ao desconectar conta.', [
                'message' => $e->getMessage(),
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, $e->getMessage());

        } catch (\Throwable $e) {
            $this->logger->error('[StripeConnect] Erro fatal ao desconectar conta.', [
                'exception' => $e,
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar desconectar a conta.');
        }

        // Retorno único para o contexto do gateway
        return $this->redirect($returnUrl);
    }

    /**
     * Cancela e remove a conta Stripe localmente quando o onboarding está pendente
     * e os detalhes da conta ainda não foram submetidos (conta 'incompleta').
     */
    #[Route(path: '/cancel-onboarding', name: 'cancel_onboarding', methods: ['POST'])]
    public function cancelOnboarding(Request $request): Response
    {
        // Define o destino de retorno (Gateway Index)
        $returnUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);

        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $localAccount = $profile->getConnectedAccountByGateway(Gateway::STRIPE);
        if (!$localAccount) {
            $this->addFlash(Toast::WARNING, 'Nenhuma conta Stripe pendente para cancelar.');
            return $this->redirect($returnUrl);
        }

        // Verificação de Status: A conta DEVE estar pendente para ser cancelada assim.
        if (!$localAccount->isPending()) {
            $this->addFlash(Toast::ERROR, 'Esta conta não está no estado de Onboarding Pendente e não pode ser cancelada desta forma.');
            return $this->redirect($returnUrl);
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
                    'workspace_profile' => $profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('[StripeConnect] Erro fatal ao cancelar onboarding.', [
                    'exception' => $e,
                    'worksapce_profile' => $profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar cancelar a conexão de pagamentos.');
            }
        } else {
            // Falha de validação (CSRF)
            $this->addFlash(Toast::ERROR, 'Falha de segurança no cancelamento. Por favor, tente novamente.');
        }

        return $this->redirect($returnUrl);
    }

    /**
     * Processa a conexão ou reconexão manual da conta Stripe usando o ID da Conta e o PIN de segurança.
     */
    #[Route(path: '/manual-connect', name: 'manual_connect', methods: ['POST'])]
    public function manualConnect(Request $request): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        // Define o destino de retorno (Gateway Index)
        $returnUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);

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
                    $profile, 
                    $dto->accountId, 
                    $dto->securityPin
                );

                $this->addFlash(Toast::SUCCESS, 'Conta Stripe conectada e PIN de segurança configurado com sucesso!');

            } catch (UserFacingException $e) {
                $this->logger->warning('[StripeConnect] Falha na conexão manual: ' . $e->getMessage(), [
                    'account_id_attempt' => $dto->accountId,
                    'workspace_profile' => $profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, $e->getMessage());
                
            } catch (\Throwable $e) {
                $this->logger->error('[StripeConnect] Erro fatal na conexão manual.', [
                    'account_id_attempt' => $dto->accountId,
                    'exception' => $e,
                    'workspace_profile' => $profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar conectar sua conta Stripe manualmente.');
            }
        } else {
            // Se o formulário falhar (CSRF ou validação de campo), o form_errors() no Twig irá mostrar a mensagem.
            // Para feedback no topo, podemos adicionar um flash genérico.
            $this->addFlash(Toast::ERROR, 'Verifique os dados fornecidos e tente novamente.');
        }
        return $this->redirect($returnUrl);
    }

    #[Route(path: '/save-security-pin', name: 'save_security_pin', methods: ['POST'])]
    public function saveSecurityPin(Request $request): Response
    {
        // Define o destino de retorno (Gateway Index)
        $returnUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);
        $profile = $this->workspace($this->wsProvider, $this->subProvider);

        // Criar o formulário para salvar o PIN de segurança
        $form = $this->createForm(SaveSecurityPinType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $securityPin = $data['securityPin'] ?? null;

            try {
                $localAccount = $profile->getConnectedAccountByGateway(Gateway::STRIPE);
                if (!$localAccount) {
                    throw new UserFacingException('Nenhuma conta Stripe conectada para definir o PIN de segurança.');
                }

                $this->connectService->setSecurityPin($localAccount, $securityPin);
                $this->addFlash(Toast::SUCCESS, 'PIN de segurança salvo com sucesso!');

            } catch (UserFacingException $e) {
                $this->logger->warning('[StripeConnect] Falha ao salvar PIN de segurança: ' . $e->getMessage(), [
                    'exception' => $e,
                    'workspace_profile' => $profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('[StripeConnect] Erro fatal ao salvar PIN de segurança.', [
                    'exception' => $e,
                    'worksapce_profile' => $profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar salvar o PIN de segurança.');
            }
        } else {
            // Falha de validação (CSRF ou campo inválido)
            $this->addFlash(Toast::ERROR, 'Falha ao salvar o PIN de segurança. Verifique os dados e tente novamente.');
        }

        return $this->redirect($returnUrl);
    }

    #[Route('/update-methods/{id}', name: 'update_methods', methods: ['POST'])]
    public function updateMethods(
        Request $request, 
        StripeConnectAccount $account,
        PaymentConfigurationGuard $guard
    ): Response {
        $profile = $account->getProfile();
        $returnUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);

        // Bloqueio por segurança se houver pedidos pendentes
        if ($guard->isFlowLocked($profile, PaymentFlow::ONLINE)) {
            $this->addFlash(Toast::ERROR, 'Não é possível alterar os métodos agora. Existem pedidos pendentes usando o Stripe.');
            return $this->redirect($returnUrl);
        }

        // Estado inicial antes da alteração
        $wasAlreadySilent = !$account->isAllowPix() && 
                            !$account->isAllowCreditCard() && 
                            !$account->isAllowTicket();

        $gatewayConfig = $this->gatewayRegistry->get(Gateway::STRIPE->value);
        $form = $this->createForm(GatewayPaymentMethodsType::class, $account, [
            'gateway_config' => $gatewayConfig,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();

            // Verifica se a conta ficou sem nenhum método permitido
            $isSilentNow = !$account->isAllowPix() && 
                        !$account->isAllowCreditCard() && 
                        !$account->isAllowTicket();

            // Sincronização com PaymentMethods
            if ($isSilentNow) {
                $settings = $profile->getPaymentMethods();
                
                if ($settings) {
                    $hasChanged = false;

                    // Desativa Pix se o gateway era Stripe
                    if ($settings->getPixOnlineGateway() === Gateway::STRIPE) {
                        $settings->setPixOnlineEnabled(false);
                        $hasChanged = true;
                    }

                    // Desativa Cartão se o gateway era Stripe
                    if ($settings->getCardOnlineGateway() === Gateway::STRIPE) {
                        $settings->setCardOnlineEnabled(false);
                        $hasChanged = true;
                    }

                    // Desativa Boleto (Ticket) se o gateway era Stripe
                    if ($settings->getTicketOnlineGateway() === Gateway::STRIPE) {
                        $settings->setTicketOnlineEnabled(false);
                        $hasChanged = true;
                    }

                    if ($hasChanged) {
                        $this->em->flush();
                    }
                }
            }
            
            // Notificação de alerta caso a conta tenha sido "silenciada"
            if ($isSilentNow && !$wasAlreadySilent) {
                $this->notificationService->notifyWorkspace(
                    $profile->getId(),
                    'Gateway Stripe sem métodos ativos',
                    sprintf('A conta Stripe (%s) foi desativada para recebimentos no checkout.', $account->getEmail()),
                    Notification::TYPE_WARNING,
                    $returnUrl
                );
            }
            
            $this->addFlash(Toast::SUCCESS, 'Preferências do Stripe atualizadas com sucesso.');
        }

        return $this->redirect($returnUrl);
    }

    private function getAuthenticatedUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException('Sessão expirada.');
        }
        return $user;
    }
    
    #[Route(path: '/connect_account', name: 'connect_account', methods: ['POST'])]
    public function connectAccount(Request $request): Response
    {
        $user = $this->getAuthenticatedUser();

        if ($user->getStripeExternalId()) {
            $this->addFlash(Toast::WARNING, 'Você já possui uma conta conectada.');
            return $this->redirectToRoute('app_user.preferences');
        }

        $form = $this->createForm(StripeConnectAccountType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $customer = $this->customerService->findCustomerByEmail($user->getEmail());

                if (!$customer) {
                    $this->addFlash(Toast::WARNING, "Nenhuma conta Stripe encontrada para <strong>{$user->getEmail()}</strong>.");
                    return $this->redirectToRoute('app_user.preferences');
                }

                $this->customerService->attachCustomerId($customer);
                $this->addFlash(Toast::SUCCESS, 'Conta Stripe vinculada com sucesso!');

            } catch (\Throwable $e) {
                $this->logger->error("Stripe Connect Error: {$e->getMessage()}", ['user' => $user->getId()]);
                $this->addFlash(Toast::ERROR, 'Falha ao conectar conta. Tente novamente mais tarde.');
            }
        }

        return $this->redirectToRoute('app_user.preferences');
    }

    #[Route(path: '/disconnect_account', name: 'disconnect_account', methods: ['POST'])]
    public function disconnectAccountUser(Request $request): Response
    {
        $user = $this->getAuthenticatedUser();
        $externalId = $user->getStripeExternalId();

        if (!$externalId) {
            return $this->redirectToRoute('app_user.preferences');
        }

        $form = $this->createForm(StripeConnectDisconnectType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Se o cliente não existe mais na API, removemos apenas o local
                $customer = $this->customerService->findCustomerByEmail($user->getEmail());
                
                if (!$customer) {
                    $this->em->remove($externalId);
                    $this->em->flush();
                } else {
                    $this->customerService->deleteLocal($customer);
                }

                $this->addFlash(Toast::SUCCESS, 'Conta desconectada com sucesso.');
            } catch (\Throwable $e) {
                $this->logger->error("Stripe Disconnect Error: {$e->getMessage()}", ['user' => $user->getId()]);
                $this->addFlash(Toast::ERROR, 'Erro ao processar desconexão.');
            }
        }

        return $this->redirectToRoute('app_user.preferences');
    }
    
}
