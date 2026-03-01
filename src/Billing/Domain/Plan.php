<?php

declare(strict_types=1);

namespace Domain\Billing\Domain;

use Domain\Billing\Domain\Enums\PlanInterval;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class Plan
{
    private Uuid $id;
    private string $name;
    private string $slug;
    private ?string $description;
    private int $priceCents;
    private PlanInterval $interval;
    private int $maxMonitors;
    private int $maxUsers;
    private int $maxStatusPages;
    private int $checkIntervalMinutes;
    private bool $customBranding;
    private bool $isActive;
    private DateTimeValue $createdAt;
    private DateTimeValue $updatedAt;

    public function __construct(
        Uuid $id,
        string $name,
        string $slug,
        ?string $description,
        int $priceCents,
        PlanInterval $interval,
        int $maxMonitors,
        int $maxUsers,
        int $maxStatusPages,
        int $checkIntervalMinutes,
        bool $customBranding
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->slug = $slug;
        $this->description = $description;
        $this->priceCents = $priceCents;
        $this->interval = $interval;
        $this->maxMonitors = $maxMonitors;
        $this->maxUsers = $maxUsers;
        $this->maxStatusPages = $maxStatusPages;
        $this->checkIntervalMinutes = $checkIntervalMinutes;
        $this->customBranding = $customBranding;
        $this->isActive = true;
        $this->createdAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();
    }

    public static function create(
        Uuid $id,
        string $name,
        string $slug,
        ?string $description,
        int $priceCents,
        PlanInterval $interval,
        int $maxMonitors,
        int $maxUsers,
        int $maxStatusPages,
        int $checkIntervalMinutes,
        bool $customBranding
    ): self {
        return new self($id, $name, $slug, $description, $priceCents, $interval, 
                       $maxMonitors, $maxUsers, $maxStatusPages, $checkIntervalMinutes, $customBranding);
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function priceCents(): int
    {
        return $this->priceCents;
    }

    public function priceDollars(): float
    {
        return $this->priceCents / 100;
    }

    public function interval(): PlanInterval
    {
        return $this->interval;
    }

    public function maxMonitors(): int
    {
        return $this->maxMonitors;
    }

    public function maxUsers(): int
    {
        return $this->maxUsers;
    }

    public function maxStatusPages(): int
    {
        return $this->maxStatusPages;
    }

    public function checkIntervalMinutes(): int
    {
        return $this->checkIntervalMinutes;
    }

    public function allowsCustomBranding(): bool
    {
        return $this->customBranding;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function createdAt(): DateTimeValue
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeValue
    {
        return $this->updatedAt;
    }

    public function update(
        string $name,
        ?string $description,
        int $priceCents,
        int $maxMonitors,
        int $maxUsers,
        int $maxStatusPages,
        int $checkIntervalMinutes,
        bool $customBranding
    ): void {
        $this->name = $name;
        $this->description = $description;
        $this->priceCents = $priceCents;
        $this->maxMonitors = $maxMonitors;
        $this->maxUsers = $maxUsers;
        $this->maxStatusPages = $maxStatusPages;
        $this->checkIntervalMinutes = $checkIntervalMinutes;
        $this->customBranding = $customBranding;
        $this->updatedAt = DateTimeValue::now();
    }

    public function activate(): void
    {
        $this->isActive = true;
        $this->updatedAt = DateTimeValue::now();
    }

    public function deactivate(): void
    {
        $this->isActive = false;
        $this->updatedAt = DateTimeValue::now();
    }
}
