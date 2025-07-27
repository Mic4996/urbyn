<?php

namespace App\Entity;

use App\Repository\CardRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\User;
use App\Enum\FundingType;

#[ORM\Entity(repositoryClass: CardRepository::class)]
#[ORM\Table(name: 'user_cards')]
class Card
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    /**
     * Usuário associado aos cartoes.
     * 
     * - Essa relação permite que um usuário tenha varios cartões ativo por vez.
     * - e possivel recuperar os cartoes apenas pelo usuário: User()->getCards()
     * 
     * @var User
     */
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'cards')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    /**
     * ID do cartão na Stripe.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'cardId', length: 255)]
    private string $cardId;

    /**
     * Marca do cartão.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'brand', length: 255)]
    private string $brand;

    /**
     * Mês de expiração do cartão.
     * @var int
     */
    #[ORM\Column(type: 'integer', name: 'expMonth', options: ['default' => 0])]
    private int $expMonth = 0;

    /**
     * Ano de expiração do cartão.
     * @var int
     */
    #[ORM\Column(type: 'integer', name: 'expYear', options: ['default' => 0])]
    private int $expYear = 0;

    /**
     * Tipo de cartão (ex: credit, debit, prepaid).
     * @var FundingType
     */
    #[ORM\Column(type: 'string', name: 'funding', enumType: FundingType::class, length: 50)]
    private FundingType $fundingType;

    /**
     * Últimos 4 dígitos do cartão.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'last4', length: 4)]
    private string $last4;

    /**
     * Nome do titular do cartão.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'name', length: 255)]
    private string $name;

    /**
     * Indica se o cartão é o padrão para o usuário.
     * @var bool
     */
    #[ORM\Column(type: 'boolean', name: 'defaultCard', options: ['default' => false])]
    private bool $defaultCard = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Obtem o usuario associado
     * @return User
     */
    public function getUser(): User
    {
        return $this->user;
    }

    /**
     * Define o usuário associado ao cartão.
     * @param User $user
     * @return self
     */
    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }


    /**
     * Obtem o ID do cartão na Stripe.
     * @return string
     */
    public function getCardId(): string
    {
        return $this->cardId;
    }

    /**
     * Define o ID do cartão na Stripe.
     * @param string $cardId
     * @return self
     */
    public function setCardId(string $cardId): self
    {
        $this->cardId = $cardId;
        return $this;
    }

    /**
     * Obtem a marca do cartão.
     * @return string
     */
    public function getBrand(): string
    {
        return $this->brand;
    }

    /**
     * Define a marca do cartão.
     * @param string $brand
     * @return self
     */
    public function setBrand(string $brand): self
    {
        $this->brand = $brand;
        return $this;
    }

    /**
     * Obtem o mês de expiração do cartão.
     * @return int
     */
    public function getExpMonth(): int
    {
        return $this->expMonth;
    }

    /**
     * Define o mês de expiração do cartão.
     * @param int $expMonth
     * @return self
     */
    public function setExpMonth(int $expMonth): self
    {
        $this->expMonth = $expMonth;
        return $this;
    }

    /**
     * Obtem o ano de expiração do cartão.
     * @return int
     */
    public function getExpYear(): int
    {
        return $this->expYear;
    }

    /**
     * Define o ano de expiração do cartão.
     * @param int $expYear
     * @return self
     */
    public function setExpYear(int $expYear): self
    {
        $this->expYear = $expYear;
        return $this;
    }


    /**
     * Obtem o tipo de cartão (ex: credit, debit, prepaid).
     * @return FundingType
     */
    public function getFundingType(): FundingType
    {
        return $this->fundingType;
    }

    /**
     * Define o tipo de cartão (ex: credit, debit, prepaid).
     * @param FundingType $fundingType
     * @return self
     */
    public function setFundingType(FundingType $fundingType): self
    {
        $this->fundingType = $fundingType;
        return $this;
    }

    /**
     * Obtem o label do tipo de cartão.
     * @return string
     */
    public function getFundingTypeLabel(): string
    {
        return $this->fundingType->getLabel();
    }

    /**
     * Obtem os últimos 4 dígitos do cartão.
     * @return string
     */
    public function getLast4(): string
    {
        return $this->last4;
    }

    /**
     * Define os últimos 4 dígitos do cartão.
     * @param string $last4
     * @return self
     */
    public function setLast4(string $last4): self
    {
        $this->last4 = $last4;
        return $this;
    }

    /**
     * Obtem o nome do titular do cartão.
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Define o nome do titular do cartão.
     * @param string $name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    /**
     * Obtem se o cartão é o padrão para o usuário.
     * @return bool
     */
    public function isDefaultCard(): bool
    {
        return $this->defaultCard;
    }

    /**
     * Define se o cartão é o padrão para o usuário.
     * @param bool $defaultCard
     * @return self
     */
    public function setDefaultCard(bool $defaultCard): self
    {
        $this->defaultCard = $defaultCard;
        return $this;
    }

}