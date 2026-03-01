<?php

declare(strict_types=1);

namespace Domain\Monitoring\Application\UseCases;

use Domain\Monitoring\Application\DTOs\CheckResultDTO;
use Domain\Monitoring\Domain\MonitorRepository;
use Domain\Shared\Domain\Uuid;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PerformDomainCheckUseCase
{
    // WHOIS servers for common TLDs
    private const WHOIS_SERVERS = [
        'com' => 'whois.verisign-grs.com',
        'net' => 'whois.verisign-grs.com',
        'org' => 'whois.pir.org',
        'io' => 'whois.nic.io',
        'co' => 'whois.nic.co',
        'dev' => 'whois.nic.google',
        'app' => 'whois.nic.google',
        'cloud' => 'whois.nic.cloud',
        'ai' => 'whois.nic.ai',
    ];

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

        $domain = $this->extractDomain($monitor->target());
        $config = $monitor->config ?? [];
        $warningDays = $config['domain_warning_days'] ?? 30;
        $criticalDays = $config['domain_critical_days'] ?? 7;
        
        $startTime = microtime(true);
        
        try {
            $expiryDate = $this->getDomainExpiryDate($domain);
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);

            if (!$expiryDate) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    null,
                    "Could not retrieve expiration date for domain: {$domain}"
                );
            }

            $now = new \DateTimeImmutable();
            $expiry = new \DateTimeImmutable($expiryDate);
            $interval = $now->diff($expiry);
            $daysUntilExpiry = (int) $interval->format('%r%a');

            if ($daysUntilExpiry < 0) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    null,
                    "Domain {$domain} has EXPIRED! Expired " . abs($daysUntilExpiry) . " days ago.",
                    [
                        'domain' => $domain,
                        'expiry_date' => $expiryDate,
                        'days_until_expiry' => $daysUntilExpiry,
                        'registrar' => $this->getRegistrar($domain),
                    ]
                );
            }

            if ($daysUntilExpiry <= $criticalDays) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    null,
                    "Domain {$domain} expires in {$daysUntilExpiry} days (CRITICAL)",
                    [
                        'domain' => $domain,
                        'expiry_date' => $expiryDate,
                        'days_until_expiry' => $daysUntilExpiry,
                        'warning_threshold' => $warningDays,
                        'critical_threshold' => $criticalDays,
                        'registrar' => $this->getRegistrar($domain),
                    ]
                );
            }

            // Success
            return new CheckResultDTO(
                $monitorId,
                'success',
                $responseTimeMs,
                200,
                null,
                [
                    'domain' => $domain,
                    'expiry_date' => $expiryDate,
                    'days_until_expiry' => $daysUntilExpiry,
                    'warning_threshold' => $warningDays,
                    'critical_threshold' => $criticalDays,
                    'registrar' => $this->getRegistrar($domain),
                ]
            );

        } catch (\Exception $e) {
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            
            Log::error("Domain check failed", [
                'monitor_id' => $monitorId,
                'domain' => $domain,
                'error' => $e->getMessage()
            ]);
            
            return new CheckResultDTO(
                $monitorId,
                'failure',
                $responseTimeMs,
                null,
                "Domain check failed: {$e->getMessage()}"
            );
        }
    }

    private function extractDomain(string $target): string
    {
        // Remove protocol
        $domain = preg_replace('#^https?://#', '', $target);
        
        // Remove path and query
        $domain = explode('/', $domain)[0];
        
        // Remove port
        $domain = explode(':', $domain)[0];
        
        // Remove www prefix
        $domain = preg_replace('#^www\.#', '', $domain);
        
        return strtolower(trim($domain));
    }

    private function getDomainExpiryDate(string $domain): ?string
    {
        // Try WHOIS lookup first
        $whoisData = $this->performWhoisLookup($domain);
        
        if ($whoisData) {
            // Parse WHOIS response for expiration date
            $patterns = [
                '/Registry Expiry Date:\s*(.+)/i',
                '/Expiration Date:\s*(.+)/i',
                '/Expiry Date:\s*(.+)/i',
                '/Renewal Date:\s*(.+)/i',
                '/Expires:\s*(.+)/i',
                '/paid-till:\s*(.+)/i',
            ];

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $whoisData, $matches)) {
                    $date = trim($matches[1]);
                    // Try to parse and standardize the date
                    $parsed = strtotime($date);
                    if ($parsed !== false) {
                        return date('Y-m-d', $parsed);
                    }
                }
            }
        }

        // Fallback: Try RDAP API (Registration Data Access Protocol)
        try {
            $rdapData = $this->queryRdap($domain);
            if ($rdapData && isset($rdapData['events'])) {
                foreach ($rdapData['events'] as $event) {
                    if (($event['eventAction'] ?? '') === 'expiration') {
                        return date('Y-m-d', strtotime($event['eventDate']));
                    }
                }
            }
        } catch (\Exception $e) {
            Log::warning("RDAP lookup failed for {$domain}", ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function performWhoisLookup(string $domain): ?string
    {
        $tld = $this->getTld($domain);
        $server = self::WHOIS_SERVERS[$tld] ?? null;

        if (!$server) {
            // Try to get WHOIS server from IANA
            $server = $this->getWhoisServerFromIana($tld);
        }

        if (!$server) {
            return null;
        }

        $socket = @fsockopen($server, 43, $errno, $errstr, 10);
        if (!$socket) {
            return null;
        }

        fwrite($socket, "{$domain}\r\n");
        
        $response = '';
        while (!feof($socket)) {
            $response .= fgets($socket, 128);
        }
        fclose($socket);

        return $response;
    }

    private function getTld(string $domain): string
    {
        $parts = explode('.', $domain);
        return strtolower(end($parts));
    }

    private function getWhoisServerFromIana(string $tld): ?string
    {
        try {
            $response = Http::timeout(10)->get("https://data.iana.org/TLD/tlds-alpha-by-domain.txt");
            // This is a simplified approach - in production, you'd want to cache IANA data
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function queryRdap(string $domain): ?array
    {
        $tld = $this->getTld($domain);
        
        // Try RDAP bootstrap
        $rdapUrls = [
            "https://rdap.org/domain/{$domain}",
            "https://rdap.nic.{$tld}/domain/{$domain}",
        ];

        foreach ($rdapUrls as $url) {
            try {
                $response = Http::timeout(10)->get($url);
                if ($response->successful()) {
                    return $response->json();
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return null;
    }

    private function getRegistrar(string $domain): ?string
    {
        $whoisData = $this->performWhoisLookup($domain);
        
        if ($whoisData && preg_match('/Registrar:\s*(.+)/i', $whoisData, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }
}
