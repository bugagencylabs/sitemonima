<?php

declare(strict_types=1);

namespace Domain\User\Domain;

use Domain\Shared\Domain\AggregateRoot;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class User extends AggregateRoot
{
    private string $email;
    private string $passwordHash;
    private string $name;
    private ?string $timezone;
    private ?DateTimeValue $emailVerifiedAt;
    private DateTimeValue $createdAt;
    private DateTimeValue $updatedAt;

    public function __construct(
        Uuid $id,
        string $email,
        string $passwordHash,
        string $name,
        ?string $timezone = null
    ) {
        $this->id = $id;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->name = $name;
        $this->timezone = $timezone ?? 'UTC';
        $this->emailVerifiedAt = null;
        $this->createdAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();

        $this->recordEvent(new UserRegistered($id, DateTimeValue::now(), $email, $name));
    }

    public static function register(
        Uuid $id,
        string $email,
        string $passwordHash,
        string $name,
        ?string $timezone = null
    ): self {
        return new self($id, $email, $passwordHash, $name, $timezone);
    }

    public function email(): string
    {
        return $this->email;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function timezone(): string
    {
        return $this->timezone;
    }

    public function emailVerifiedAt(): ?DateTimeValue
    {
        return $this->emailVerifiedAt;
    }

    public function createdAt(): DateTimeValue
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeValue
    {
        return $this->updatedAt;
    }

    public function verifyEmail(): void
    {
        $this->emailVerifiedAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();
        $this->recordEvent(new UserEmailVerified($this->id, DateTimeValue::now()));
    }

    public function updateProfile(string $name, ?string $timezone = null): void
    {
        $this->name = $name;
        if ($timezone !== null) {
            $this->timezone = $timezone;
        }
        $this->updatedAt = DateTimeValue::now();
        $this->recordEvent(new UserProfileUpdated($this->id, DateTimeValue::now(), $name));
    }

    public function changePassword(string $newPasswordHash): void
    {
        $this->passwordHash = $newPasswordHash;
        $this->updatedAt = DateTimeValue::now();
        $this->recordEvent(new UserPasswordChanged($this->id, DateTimeValue::now()));
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt !== null;
    }
}
