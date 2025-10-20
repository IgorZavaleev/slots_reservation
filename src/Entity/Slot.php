<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'slots')]
class Slot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'integer')]
    private int $capacity;

    #[ORM\Column(type: 'integer')]
    private int $remaining;

    public function __construct(int $capacity, int $remaining)
    {
        $this->capacity = $capacity;
        $this->remaining = $remaining;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function getRemaining(): int
    {
        return $this->remaining;
    }

    public function setRemaining(int $remaining): void
    {
        $this->remaining = $remaining;
    }

    public function isAvailable(): bool
    {
        return $this->remaining > 0;
    }

    public function decreaseRemaining(): void
    {
        if ($this->remaining <= 0) {
            throw new \RuntimeException('Cannot decrease remaining capacity below zero');
        }
        $this->remaining--;
    }

    public function increaseRemaining(): void
    {
        if ($this->remaining >= $this->capacity) {
            throw new \RuntimeException('Cannot increase remaining capacity above total capacity');
        }
        $this->remaining++;
    }
}
