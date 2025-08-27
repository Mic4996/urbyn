<?php

namespace App\Entity;

use App\Entity\User;
use App\Repository\PushSubscriptionRepository;
use Doctrine\ORM\Mapping as ORM;
use WebPush\Subscription as WebPushSubscription;

#[ORM\Entity(repositoryClass: PushSubscriptionRepository::class)]
#[ORM\Table(name: 'core__push_subscriptions')]
#[ORM\HasLifecycleCallbacks]
class PushSubscription extends WebPushSubscription
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    /**
     * O endpoint da subscrição de push.
     */
    #[ORM\Column(type: 'text')]
    private string $endpoint;

    /**
     * A chave pública (p256dh) para a encriptação.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $publicKey = null;

    /**
     * O token de autenticação para a encriptação.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $authToken = null;

    /**
     * O utilizador associado a esta subscrição (a este dispositivo/navegador).
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: true, onDelete: 'CASCADE')]
    private ?User $user = null;

    public function __construct(string $endpoint, ?string $publicKey = null, ?string $authToken = null)
    {
        // 1. Inicializa o objeto pai para que a biblioteca web-push possa usá-lo.
        parent::__construct($endpoint);
        if ($publicKey) {
            $this->setKey('p256dh', $publicKey);
        }
        if ($authToken) {
            $this->setKey('auth', $authToken);
        }

        // 2. Define as propriedades locais para que o Doctrine possa persisti-las.
        $this->endpoint = $endpoint;
        $this->publicKey = $publicKey;
        $this->authToken = $authToken;
    }

    /**
     * Callback CRUCIAL. Após o Doctrine carregar a entidade da base de dados,
     * este método garante que o estado do objeto pai (WebPush\Subscription)
     * é corretamente inicializado com os dados persistidos.
     */
    #[ORM\PostLoad]
    public function initializeParentOnLoad(): void
    {
        parent::__construct($this->endpoint);
        if ($this->publicKey) {
            $this->setKey('p256dh', $this->publicKey);
        }
        if ($this->authToken) {
            $this->setKey('auth', $this->authToken);
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }
}
