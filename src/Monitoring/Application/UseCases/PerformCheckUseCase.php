<?php

namespace Domain\Monitoring\Application\UseCases;

use Domain\Monitoring\Application\DTOs\CheckResultDTO;
use Domain\Monitoring\Domain\Enums\CheckResultStatus;
use Domain\Monitoring\Domain\MonitorRepository;
use Domain\Shared\Domain\Uuid;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class PerformCheckUseCase
{
    public function __construct(
        private readonly MonitorRepository $monitorRepository
    ) {
    }

    public function execute(CheckResultDTO $dto): void
    {
        $monitor = $this->monitorRepository->findById(Uuid::generate($dto->monitorId));
        if (!$monitor) {
            throw new \InvalidArgumentException('Monitor not found');
        }

        $status = new CheckResultStatus($dto->status);
        $monitor->recordCheck($status, $dto->responseTimeMs, $dto->httpStatusCode, $dto->errorMessage);
        
        $this->monitorRepository->save($monitor);
    }

    public function executeLiveCheck(string $monitorId): CheckResultDTO
    {
        $monitor = $this->monitorRepository->findById(Uuid::generate($monitorId));
        if (!$monitor) {
            throw new \InvalidArgumentException('Monitor not found');
        }

        $client = new Client([
            'timeout' => $monitor->timeoutSeconds(),
            'allow_redirects' => true,
        ]);

        $startTime = microtime(true);
        
        try {
            $response = $client->request($monitor->type()->value(), $monitor->target(), [
                'headers' => $monitor->type()->value() ?? [],
                'body' => null, // For now, simple GET requests
            ]);

            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            $httpStatusCode = $response->getStatusCode();
            
            $expectedCodes = [200]; // Simplified
            $isSuccess = in_array($httpStatusCode, $expectedCodes, true);

            return new CheckResultDTO(
                $monitorId,
                $isSuccess ? 'success' : 'failure',
                $responseTimeMs,
                $httpStatusCode
            );
        } catch (RequestException $e) {
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            
            return new CheckResultDTO(
                $monitorId,
                'failure',
                $responseTimeMs,
                $e->getResponse()?->getStatusCode(),
                $e->getMessage()
            );
        }
    }
}
