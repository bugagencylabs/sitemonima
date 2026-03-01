<?php

declare(strict_types=1);

namespace Domain\Organization\Domain;

use Domain\Organization\Domain\Enums\OrganizationRole;
use Domain\Organization\Domain\Enums\OrganizationStatus;
use Domain\Organization\Domain\Events\MemberAdded;
use Domain\Organization\Domain\Events\MemberRemoved;
use Domain\Organization\Domain\Events\MemberRoleChanged;
use Domain\Organization\Domain\Events\OrganizationCreated;
use Domain\Organization\Domain\Events\OrganizationSuspended;
use Domain\Shared\Domain\AggregateRoot;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class Organization extends AggregateRoot
{
    private string $name;
    private string $slug;
    private OrganizationStatus $status;
    private ?string $billingEmail;
    private ?string $logoUrl;
    private Uuid $ownerId;
    /** @var OrganizationMember[] */
    private array $members = [];
    private DateTimeValue $createdAt;
    private DateTimeValue $updatedAt;

    public function __construct(
        Uuid $id,
        string $name,
        string $slug,
        Uuid $ownerId,
        ?string $billingEmail = null,
        ?string $logoUrl = null
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->slug = $slug;
        $this->status = OrganizationStatus::active();
        $this->billingEmail = $billingEmail;
        $this->logoUrl = $logoUrl;
        $this->ownerId = $ownerId;
        $this->createdAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();

        // Owner is automatically added as a member
        $this->addMember($ownerId, OrganizationRole::owner());

        $this->recordEvent(new OrganizationCreated($id, DateTimeValue::now(), $name, $slug, $ownerId));
    }

    public static function create(
        Uuid $id,
        string $name,
        string $slug,
        Uuid $ownerId,
        ?string $billingEmail = null,
        ?string $logoUrl = null
    ): self {
        return new self($id, $name, $slug, $ownerId, $billingEmail, $logoUrl);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function status(): OrganizationStatus
    {
        return $this->status;
    }

    public function billingEmail(): ?string
    {
        return $this->billingEmail;
    }

    public function logoUrl(): ?string
    {
        return $this->logoUrl;
    }

    public function ownerId(): Uuid
    {
        return $this->ownerId;
    }

    public function createdAt(): DateTimeValue
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeValue
    {
        return $this->updatedAt;
    }

    /**
     * @return OrganizationMember[]
     */
    public function members(): array
    {
        return $this->members;
    }

    public function addMember(Uuid $userId, OrganizationRole $role): OrganizationMember
    {
        $member = new OrganizationMember(
            Uuid::generate(),
            $this->id,
            $userId,
            $role,
            DateTimeValue::now()
        );
        
        $this->members[] = $member;
        $this->updatedAt = DateTimeValue::now();

        $this->recordEvent(new MemberAdded($this->id, DateTimeValue::now(), $userId, $role->value()));

        return $member;
    }

    public function removeMember(Uuid $userId): void
    {
        if ($userId->equals($this->ownerId)) {
            throw new \DomainException('Cannot remove the organization owner');
        }

        $this->members = array_filter(
            $this->members,
            fn (OrganizationMember $member) => !$member->userId()->equals($userId)
        );
        
        $this->updatedAt = DateTimeValue::now();
        $this->recordEvent(new MemberRemoved($this->id, DateTimeValue::now(), $userId));
    }

    public function changeMemberRole(Uuid $userId, OrganizationRole $newRole): void
    {
        foreach ($this->members as $member) {
            if ($member->userId()->equals($userId)) {
                $oldRole = $member->role();
                $member->changeRole($newRole);
                $this->updatedAt = DateTimeValue::now();
                
                $this->recordEvent(new MemberRoleChanged(
                    $this->id,
                    DateTimeValue::now(),
                    $userId,
                    $oldRole->value(),
                    $newRole->value()
                ));
                return;
            }
        }
        
        throw new \DomainException('Member not found');
    }

    public function hasMember(Uuid $userId): bool
    {
        foreach ($this->members as $member) {
            if ($member->userId()->equals($userId)) {
                return true;
            }
        }
        return false;
    }

    public function getMember(Uuid $userId): ?OrganizationMember
    {
        foreach ($this->members as $member) {
            if ($member->userId()->equals($userId)) {
                return $member;
            }
        }
        return null;
    }

    public function isOwner(Uuid $userId): bool
    {
        return $this->ownerId->equals($userId);
    }

    public function isAdmin(Uuid $userId): bool
    {
        $member = $this->getMember($userId);
        if ($member === null) {
            return false;
        }
        return $member->role()->equals(OrganizationRole::owner()) ||
               $member->role()->equals(OrganizationRole::admin());
    }

    public function updateDetails(string $name, ?string $billingEmail = null, ?string $logoUrl = null): void
    {
        $this->name = $name;
        $this->billingEmail = $billingEmail ?? $this->billingEmail;
        $this->logoUrl = $logoUrl ?? $this->logoUrl;
        $this->updatedAt = DateTimeValue::now();
    }

    public function updateSlug(string $slug): void
    {
        $this->slug = $slug;
        $this->updatedAt = DateTimeValue::now();
    }

    public function suspend(): void
    {
        $this->status = OrganizationStatus::suspended();
        $this->updatedAt = DateTimeValue::now();
        $this->recordEvent(new OrganizationSuspended($this->id, DateTimeValue::now()));
    }

    public function activate(): void
    {
        $this->status = OrganizationStatus::active();
        $this->updatedAt = DateTimeValue::now();
    }

    public function isActive(): bool
    {
        return $this->status->equals(OrganizationStatus::active());
    }
}
