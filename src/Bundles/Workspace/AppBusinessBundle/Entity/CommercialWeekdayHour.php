<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Enum\HourType;
use App\Bundles\Workspace\AppBusinessBundle\Enum\Weekday;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialWeekdayHourRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommercialWeekdayHourRepository::class)]
#[ORM\Table(name: 'commercial__weekday_hours')]
#[ORM\HasLifecycleCallbacks]
class CommercialWeekdayHour
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: CommercialAccount::class, inversedBy: 'weekdayHour')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private CommercialAccount $commercialAccount;

    /**
     * @var HourType
     */
    #[ORM\Column(type: 'string', enumType: HourType::class, name: 'hourType', length: 50)]
    private HourType $hourType;

    #[ORM\Column(type: 'datetime', name: 'createdAt')]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: 'datetime', name: 'modifiedAt')]
    private \DateTimeInterface $modifiedAt;

    #[ORM\OneToMany(mappedBy: "commercialWeekdayHour", targetEntity: CommercialDailyHour::class, cascade: ["persist"])]
    private Collection $dailyHours;

    public function __construct()
    {
        $this->dailyHours = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTime();
        $this->createdAt = $now;
        $this->modifiedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->modifiedAt = new \DateTime();
    } 

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommercialAccount(): CommercialAccount
    {
        return $this->commercialAccount;
    }

    public function setCommercialAccount(CommercialAccount $commercialAccount): self
    {
        $this->commercialAccount = $commercialAccount;
        return $this;
    }

    /**
     * Retorna o tipo de hora.
     * @return HourType
     */
    public function getHourType(): HourType
    {
        return $this->hourType;
    }

    /**
     * Verifica se é horário integral.
     * @return bool
     */
    public function isFullTime(): bool
    {
        return $this->hourType === HourType::FULL_TIME;
    }

    /**
     * Verifica se é horário de agendamento.
     * @return bool
     */
    public function isScheduleTime(): bool
    {
        return $this->hourType === HourType::SCHEDULING;
    }

    /**
     * Verifica se é horário de seleção.
     * @return bool
     */
    public function isSelectedTime(): bool
    {
        return $this->hourType === HourType::SELECTED_TIME;
    }


    /**
     * Define o tipo de hora.
     * @param HourType $hourType
     * @return self
     */
    public function setHourType(HourType $hourType): self
    {
        $this->hourType = $hourType;
        return $this;
    }

    /**
     * Retorna a data de criação.
     * @return \DateTime
     */
    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }

    /**
     * Define a data de criação.
     * @param \DateTime $createdAt
     * @return self
     */
    public function setCreatedAt(\DateTime $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    /**
     * Retorna a data de modificação.
     * @return \DateTime
     */
    public function getModifiedAt(): \DateTime
    {
        return $this->modifiedAt;
    }

    /**
     * Define a data de modificação.
     * @param \DateTime $modifiedAt
     * @return self
     */
    public function setModifiedAt(\DateTime $modifiedAt): self
    {
        $this->modifiedAt = $modifiedAt;
        return $this;
    }

    /**
     * Retorna a coleção de horários diários.
     * @return Collection
     */
    public function getDailyHours(): Collection
    {
        return $this->dailyHours;
    }

    /**
     * Define a coleção de horários diários.
     * @param Collection $dailyHours
     * @return self
     */
    public function setDailyHours(Collection $dailyHours): self
    {
        $this->dailyHours = $dailyHours;
        return $this;
    }

    /**
     * Verifica se o negócio está aberto em todos os dias.
     * @return bool
     */
    public function isOpenAllDays(): bool
    {
        $days = $this->dailyHours->map(fn(CommercialDailyHour $dailyHour) => $dailyHour->isBusinessOpen());
        return $days->contains(false) === false;
    }

    /**
     * Obtém os dias fechados.
     * @return array
     */
/*     public function getClosedDays(): array
    {
        $days = $this->dailyHours->filter(fn(DailyHour $dailyHour) => !$dailyHour->isBusinessOpen());
        return $days->map(fn(DailyHour $dailyHour) => $dailyHour->getWeekday()->getFirstLetter())->toArray();
    } */
    public function getClosedDays(): array
    {
        $closedDaysData = [];
        $days = $this->dailyHours->filter(fn(CommercialDailyHour $dailyHour) => !$dailyHour->isBusinessOpen());

        foreach ($days as $dailyHour) {
            $dayName = $dailyHour->getWeekday()->getDayName();
            $closedDaysData[$dayName] = $dailyHour->getWeekday()->getFirstLetter();
        }

        return $closedDaysData;
    }


    /**
     * Obtém os dias da semana que estão abertos.
     * @return Collection<int, Weekday> Retorna uma coleção de objetos Weekday representando os dias abertos.
     */
    public function getOpenDays(): Collection
    {
        if ($this->dailyHours->isEmpty()) {
            return new ArrayCollection(); // Retorna uma coleção vazia
        }

        return $this->dailyHours
            ->filter(fn(CommercialDailyHour $dailyHour) => $dailyHour->isBusinessOpen())
            ->map(fn(CommercialDailyHour $dailyHour) => $dailyHour);
    }

    /**
     * Verifica se o negócio está aberto agora.
     * @param \DateTimeInterface|null $now
     * @return bool
     */
    public function isOpenNow(?\DateTimeInterface $now = null): bool
    {
        $now = $now ?? new \DateTimeImmutable();
        $currentTime = (int)$now->format('Hi'); // Ex: 2230
        $todayEnum = Weekday::from(strtolower($now->format('D'))); // DOM, SEG, TER, etc.

        foreach ($this->getDailyHours() as $dailyHour) {
            if ($dailyHour->getWeekday() !== $todayEnum) {
                continue;
            }

            if (!$dailyHour->isBusinessOpen()) {
                return false;
            }

            $open = (int)$dailyHour->getOpeningTime()->format('Hi');
            $close = (int)$dailyHour->getClosingTime()->format('Hi');

            if ($open < $close) {
                // Ex: 08:00 - 18:00
                if ($currentTime >= $open && $currentTime <= $close) {
                    return true;
                }
            } else {
                // Ex: 22:00 - 02:00 (passa da meia-noite)
                if ($currentTime >= $open || $currentTime <= $close) {
                    return true;
                }
            }

            if ($dailyHour->isAdditionalTimeSaved()) {
                $addOpen = (int)$dailyHour->getAdditionalOpeningTime()->format('Hi');
                $addClose = (int)$dailyHour->getAdditionalClosingTime()->format('Hi');

                if ($addOpen < $addClose) {
                    if ($currentTime >= $addOpen && $currentTime <= $addClose) {
                        return true;
                    }
                } else {
                    if ($currentTime >= $addOpen || $currentTime <= $addClose) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}