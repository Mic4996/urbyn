<?php

namespace App\Entity\Abstracts\Traits;

use App\Entity\OrderChangeLog;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

trait OrderLogTrait
{
    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderChangeLog::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['changedAt' => 'DESC', 'id' => 'DESC'])]
    private Collection $changeLogs;

    protected function initializeOrderLogs(): void
    {
        $this->changeLogs = new ArrayCollection();
    }

    public function getChangeLogs(): Collection { return $this->changeLogs; }
    public function addChangeLog(OrderChangeLog $changeLog): self
    {
        if (!$this->changeLogs->contains($changeLog)) {
            $this->changeLogs->add($changeLog);
            $changeLog->setOrder($this);
        }
        return $this;
    }
}