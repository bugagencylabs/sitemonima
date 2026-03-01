<?php

namespace Domain\Monitoring\Application\UseCases;

use Domain\Billing\Domain\SubscriptionRepository;
use Domain\Monitoring\Application\DTOs\CreateMonitorDTO;
use Domain\Monitoring\Domain\Enums\MonitorType;
use Domain\Monitoring\Domain\Monitor;
use Domain\Monitoring\Domain\MonitorRepository;
use Domain\Organization\Domain\OrganizationRepository;
use Domain\Shared\Domain\Uuid;

class CreateMonitorUseCase
{
    public function __construct(
        private readonly MonitorRepository $monitorRepository,
        private readonly OrganizationRepository $organizationRepository,
        private readonly SubscriptionRepository $subscriptionRepository
    ) {
    }

    public function execute(CreateMonitorDTO $dto): Monitor
    {
        // Validate organization exists
        $organization = $this->organizationRepository->findById(Uuid::generate($dto->organizationId));
        if (!$organization) {
            throw new \InvalidArgumentException('Organization not found');
        }

        // Check monitor limits based on subscription
        $subscription = $this->subscriptionRepository->findByOrganizationId($organization->id());
        if (!$subscription || !$subscription->isActive()) {
            throw new \InvalidArgumentException('No active subscription');
        }

        $existingMonitors = $this->monitorRepository->findByOrganizationId($organization->id());
        // Note: In a real implementation, you'd check against the plan limits
        // This is simplified for demonstration

        $monitor = Monitor::create(
            Uuid::generate(),
            Uuid::generate($dto->organizationId),
            $dto->name,
            new MonitorType($dto->type),
            $dto->target,
            $dto->method,
            $dto->headers,
            $dto->body,
            $dto->intervalMinutes,
            $dto->timeoutSeconds,
            $dto->expectedStatusCodes,
            $dto->consecutiveThreshold
        );

        $this->monitorRepository->save($monitor);

        return $monitor;
    }
}
