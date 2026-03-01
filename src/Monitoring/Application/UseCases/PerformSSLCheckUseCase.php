<?php

declare(strict_types=1);

namespace Domain\Monitoring\Application\UseCases;

use Domain\Monitoring\Application\DTOs\CheckResultDTO;
use Domain\Monitoring\Domain\MonitorRepository;
use Domain\Shared\Domain\Uuid;
use Illuminate\Support\Facades\Log;

class PerformSSLCheckUseCase
{
    public function __construct(
        private readonly MonitorRepository $monitorRepository
    ) {
    }

    public function execute(string $monitorId): CheckResultDTO
    {
        $monitor = $this->monitorRepository->findById(Uuid::generate($monitorId));
        if (!$monitor) {
            throw new \InvalidArgumentException('Monitor not found');
        }

        $target = $monitor->target();
        
        // Extract hostname from URL if needed
        $hostname = $this->extractHostname($target);
        
        $startTime = microtime(true);
        
        try {
            $certInfo = $this->getCertificateInfo($hostname);
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);

            if (!$certInfo) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    null,
                    "Could not retrieve SSL certificate for {$hostname}"
                );
            }

            $now = time();
            $expiryTimestamp = $certInfo['validTo_time_t'];
            $daysUntilExpiry = (int) (($expiryTimestamp - $now) / 86400);
            
            // Get certificate details for metadata
            $subject = $certInfo['subject']['CN'] ?? 'Unknown';
            $issuer = $certInfo['issuer']['O'] ?? ($certInfo['issuer']['CN'] ?? 'Unknown');
            
            // Check configured threshold (default 14 days)
            $config = $monitor->config ?? [];
            $warningDays = $config['ssl_warning_days'] ?? 14;
            $criticalDays = $config['ssl_critical_days'] ?? 7;

            // Determine status based on certificate validity
            if ($daysUntilExpiry < 0) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    null,
                    "SSL certificate for {$hostname} has EXPIRED {$daysUntilExpiry} days ago (issued by: {$issuer})",
                    [
                        'days_until_expiry' => $daysUntilExpiry,
                        'subject' => $subject,
                        'issuer' => $issuer,
                        'valid_from' => date('Y-m-d H:i:s', $certInfo['validFrom_time_t']),
                        'valid_to' => date('Y-m-d H:i:s', $expiryTimestamp),
                    ]
                );
            }

            if ($daysUntilExpiry <= $criticalDays) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    null,
                    "SSL certificate expires in {$daysUntilExpiry} days (CRITICAL) - {$subject}",
                    [
                        'days_until_expiry' => $daysUntilExpiry,
                        'warning_threshold' => $warningDays,
                        'critical_threshold' => $criticalDays,
                        'subject' => $subject,
                        'issuer' => $issuer,
                        'valid_from' => date('Y-m-d H:i:s', $certInfo['validFrom_time_t']),
                        'valid_to' => date('Y-m-d H:i:s', $expiryTimestamp),
                    ]
                );
            }

            // Success - certificate is valid
            return new CheckResultDTO(
                $monitorId,
                'success',
                $responseTimeMs,
                200,
                null,
                [
                    'days_until_expiry' => $daysUntilExpiry,
                    'subject' => $subject,
                    'issuer' => $issuer,
                    'valid_from' => date('Y-m-d H:i:s', $certInfo['validFrom_time_t']),
                    'valid_to' => date('Y-m-d H:i:s', $expiryTimestamp),
                    'serial_number' => $certInfo['serialNumber'] ?? null,
                ]
            );

        } catch (\Exception $e) {
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            
            Log::error("SSL check failed", [
                'monitor_id' => $monitorId,
                'hostname' => $hostname,
                'error' => $e->getMessage()
            ]);
            
            return new CheckResultDTO(
                $monitorId,
                'failure',
                $responseTimeMs,
                null,
                "SSL check failed: {$e->getMessage()}"
            );
        }
    }

    private function extractHostname(string $target): string
    {
        // Remove protocol if present
        $hostname = preg_replace('#^https?://#', '', $target);
        
        // Remove path and query string
        $hostname = explode('/', $hostname)[0];
        
        // Remove port if present
        $hostname = explode(':', $hostname)[0];
        
        return $hostname;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getCertificateInfo(string $hostname): ?array
    {
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client(
            "ssl://{$hostname}:443",
            $errno,
            $errstr,
            30,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$socket) {
            Log::warning("Could not connect to {$hostname}:443", ['error' => $errstr]);
            return null;
        }

        $contextParams = stream_context_get_params($socket);
        fclose($socket);

        if (!isset($contextParams['options']['ssl']['peer_certificate'])) {
            return null;
        }

        $cert = $contextParams['options']['ssl']['peer_certificate'];
        $certInfo = openssl_x509_parse($cert);
        
        return $certInfo ?: null;
    }
}
