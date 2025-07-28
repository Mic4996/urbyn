<?php

namespace App\Service\Stripe;

use App\Entity\Card;
use App\Entity\User;
use App\Enum\FundingType;
use App\Entity\ExternalId;
use App\Repository\ExternalIdRepository;
use Stripe\Customer as StripeCustomer;
use Stripe\PaymentMethod as StripePaymentMethod;
use App\Service\Stripe\StripeCustomerManager;

/**
 * Gerencia a sincronização dos Meios de Pagamento (PaymentMethod) do Stripe
 * com os cartões salvos no banco de dados local.
 */
class PaymentMethodService
{
    public function __construct(
        private readonly StripeCustomerService $stripeCustomerService,
        private readonly CardService $cardService,
        private readonly ExternalIdRepository $externalIdRepository
    ) {}

    /**
     * Ponto de entrada para sincronizar um meio de pagamento anexado a um cliente.
     * Chamado, por exemplo, por um webhook 'payment_method.attached'.
     */
    public function handlePaymentMethodAttached(StripePaymentMethod $paymentMethod): void
    {
        $this->syncFromStripe($paymentMethod);
    }

    /**
     * Ponto de entrada para sincronizar um meio de pagamento que foi atualizado.
     * Chamado, por exemplo, por um webhook 'payment_method.updated'.
     */
    public function handlePaymentMethodUpdated(StripePaymentMethod $paymentMethod): void
    {
        $this->syncFromStripe($paymentMethod);
    }

    /**
     * Orquestra a sincronização de um PaymentMethod do Stripe para a base de dados local.
     */
    private function syncFromStripe(StripePaymentMethod $paymentMethod): void
    {
        // 1. Obtém as entidades necessárias (usuário local e cliente do Stripe)
        $user = $this->findUserByStripeCustomerId($paymentMethod->customer);
        $stripeCustomer = $this->stripeCustomerService->retrieveCustomer($paymentMethod->customer);

        if ($stripeCustomer === null) {
            throw new \RuntimeException("Erro! Não foi possível obter o cliente no Stripe: {$paymentMethod->customer}");
        }

        // 2. Determina se este cartão deve ser o padrão e atualiza o estado (local e no Stripe)
        $isDefault = $this->manageDefaultCardStatus($paymentMethod, $stripeCustomer, $user);

        // 3. Cria ou atualiza o cartão na base de dados local
        $this->createOrUpdateCardEntity($paymentMethod, $stripeCustomer, $user, $isDefault);
    }

    /**
     * Busca um usuário no banco de dados local a partir do ID do cliente Stripe.
     *
     * @param string $stripeCustomerId O ID do cliente Stripe.
     * @return User O objeto User associado.
     * @throws \RuntimeException Se o usuário não for encontrado.
     */
    private function findUserByStripeCustomerId(string $stripeCustomerId): User
    {
        // Busca o ExternalId que corresponde ao stripeCustomerId e ao provedor Stripe Customer
        /** @var ExternalId|null $externalId */
        $externalId = $this->externalIdRepository->findOneBy([
            'identifier' => $stripeCustomerId,
            'provider' => StripeCustomerManager::PROVIDER_STRIPE_CUSTOMER
        ]);

        if ($externalId === null) {
            throw new \RuntimeException("Erro! ExternalId não encontrado para o customer ID: {$stripeCustomerId}");
        }

        $user = $externalId->getUser();

        if ($user === null) {
            // Isso não deveria acontecer se o JoinColumn for nullable=false, mas é uma boa verificação
            throw new \RuntimeException("Erro! Usuário associado ao ExternalId {$externalId->getId()} (Stripe Customer ID: {$stripeCustomerId}) não encontrado.");
        }

        return $user;
    }

    /**
     * Verifica e define o status de "cartão padrão".
     * Garante que o estado no Stripe e no banco de dados local estejam consistentes.
     *
     * @return bool Retorna true se o cartão for o padrão.
     */
    private function manageDefaultCardStatus(StripePaymentMethod $paymentMethod, StripeCustomer $stripeCustomer, User $user): bool
    {
        $isDefault = false;
        $defaultStripePmId = $stripeCustomer->invoice_settings->default_payment_method;

        // Se o cliente Stripe não tem um meio de pagamento padrão, define este como o novo padrão.
        if ($defaultStripePmId === null) {
            $this->stripeCustomerService->updateDefaultPaymentMethod(
                $stripeCustomer->id,
                $paymentMethod->id
            );
            $isDefault = true;
        } else {
            // Se já existe um padrão, verifica se é este cartão.
            $isDefault = ($paymentMethod->id === $defaultStripePmId);
        }

        // Se este cartão for o padrão, remove o status "padrão" dos outros cartões do usuário no DB local.
        if ($isDefault) {
            $this->cardService->resetDefaultCardsExcept($user, $paymentMethod->id);
        }

        return $isDefault;
    }

    /**
     * Encontra um cartão existente ou cria um novo e o preenche com os dados do Stripe.
     */
    private function createOrUpdateCardEntity(StripePaymentMethod $paymentMethod, StripeCustomer $stripeCustomer, User $user, bool $isDefault): void
    {
        // Tenta encontrar o cartão pelo ID do PaymentMethod
        $card = $this->findCardByUserAndPaymentMethodId($user, $paymentMethod->id);

        if ($card === null) {
            // Se não existe, cria uma nova entidade Card
            $card = new Card();
            $card->setUser($user);
            $isNew = true;
        }

        // Preenche ou atualiza os dados do cartão
        $this->mapStripeDataToCard($card, $paymentMethod, $stripeCustomer, $isDefault);

        // Salva as alterações no banco de dados
        if (isset($isNew)) {
            $this->cardService->createCard($card);
        } else {
            $this->cardService->updateCard($card);
        }
    }

    /**
     * Mapeia os dados de um objeto PaymentMethod e Customer do Stripe para uma entidade Card local.
     */
    private function mapStripeDataToCard(Card $card, StripePaymentMethod $paymentMethod, StripeCustomer $stripeCustomer, bool $isDefault): void
    {
        $stripeCardDetails = $paymentMethod->card;
        if ($stripeCardDetails === null) {
            throw new \InvalidArgumentException("O PaymentMethod informado não é do tipo 'card'.");
        }

        $card->setCardId($paymentMethod->id) // O ID principal a ser salvo é o do PaymentMethod (pm_xxx)
             ->setBrand($stripeCardDetails->brand)
             ->setName($stripeCustomer->name) // Mantida a lógica original de usar o nome do cliente
             ->setLast4($stripeCardDetails->last4)
             ->setExpMonth($stripeCardDetails->exp_month)
             ->setExpYear($stripeCardDetails->exp_year)
             ->setFundingType(FundingType::from($stripeCardDetails->funding))
             ->setDefaultCard($isDefault);
    }
    
    /**
     * Procura por um cartão existente associado a um usuário pelo ID do PaymentMethod.
     */
    private function findCardByUserAndPaymentMethodId(User $user, string $paymentMethodId): ?Card
    {
        foreach ($user->getCards() as $card) {
            if ($card->getCardId() === $paymentMethodId) {
                return $card;
            }
        }
        return null;
    }
}