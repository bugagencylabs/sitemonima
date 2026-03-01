<?php

declare(strict_types=1);

namespace Domain\Monitoring\Application\UseCases;

use Domain\Monitoring\Application\DTOs\CheckResultDTO;
use Domain\Monitoring\Domain\MonitorRepository;
use Domain\Shared\Domain\Uuid;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class PerformKeywordCheckUseCase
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
        $config = $monitor->config ?? [];
        
        // Get keyword check configuration
        $keyword = $config['keyword'] ?? '';
        $matchType = $config['match_type'] ?? 'contains'; // contains, not_contains, regex, css_selector, xpath
        $caseSensitive = $config['case_sensitive'] ?? false;
        $expectedPresence = $config['expected_presence'] ?? true; // true = should contain, false = should NOT contain
        $maxRedirects = $config['max_redirects'] ?? 5;
        
        if (empty($keyword)) {
            return new CheckResultDTO(
                $monitorId,
                'failure',
                0,
                null,
                "Keyword not configured for monitor"
            );
        }

        $startTime = microtime(true);
        
        try {
            $client = new Client([
                'timeout' => $monitor->timeoutSeconds(),
                'allow_redirects' => [
                    'max' => $maxRedirects,
                    'strict' => true,
                    'referer' => true,
                    'protocols' => ['http', 'https'],
                ],
                'headers' => $this->buildHeaders($config),
            ]);

            $response = $client->request('GET', $target);
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            $httpStatusCode = $response->getStatusCode();
            $body = (string) $response->getBody();
            
            // Perform keyword check
            $checkResult = $this->checkKeyword($body, $keyword, $matchType, $caseSensitive, $config);
            $keywordFound = $checkResult['found'];
            $matchDetails = $checkResult['details'];
            
            // Determine success based on expected presence
            $isSuccess = $expectedPresence ? $keywordFound : !$keywordFound;
            
            if (!$isSuccess) {
                $expectedText = $expectedPresence ? 'should contain' : 'should NOT contain';
                $errorMessage = $expectedPresence 
                    ? "Keyword '{$keyword}' not found in page content"
                    : "Keyword '{$keyword}' was found in page content (but should not be present)";
                
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    $httpStatusCode,
                    $errorMessage,
                    [
                        'keyword' => $keyword,
                        'match_type' => $matchType,
                        'expected_presence' => $expectedPresence,
                        'case_sensitive' => $caseSensitive,
                        'actual_presence' => $keywordFound,
                        'match_details' => $matchDetails,
                        'page_size_bytes' => strlen($body),
                        'http_status' => $httpStatusCode,
                    ]
                );
            }

            // Success
            return new CheckResultDTO(
                $monitorId,
                'success',
                $responseTimeMs,
                $httpStatusCode,
                null,
                [
                    'keyword' => $keyword,
                    'match_type' => $matchType,
                    'expected_presence' => $expectedPresence,
                    'case_sensitive' => $caseSensitive,
                    'keyword_found' => $keywordFound,
                    'match_details' => $matchDetails,
                    'page_size_bytes' => strlen($body),
                    'http_status' => $httpStatusCode,
                ]
            );

        } catch (RequestException $e) {
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            
            return new CheckResultDTO(
                $monitorId,
                'failure',
                $responseTimeMs,
                $e->getResponse()?->getStatusCode(),
                "Failed to fetch page: {$e->getMessage()}"
            );
        } catch (\Exception $e) {
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            
            Log::error("Keyword check failed", [
                'monitor_id' => $monitorId,
                'target' => $target,
                'error' => $e->getMessage()
            ]);
            
            return new CheckResultDTO(
                $monitorId,
                'failure',
                $responseTimeMs,
                null,
                "Keyword check failed: {$e->getMessage()}"
            );
        }
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, string>
     */
    private function buildHeaders(array $config): array
    {
        $headers = [
            'User-Agent' => $config['user_agent'] ?? 'SiteMonitor/1.0 Keyword Checker',
        ];

        if (!empty($config['custom_headers'])) {
            foreach ($config['custom_headers'] as $header) {
                if (!empty($header['name']) && !empty($header['value'])) {
                    $headers[$header['name']] = $header['value'];
                }
            }
        }

        return $headers;
    }

    /**
     * @param array<string, mixed> $config
     * @return array{found: bool, details: array<string, mixed>}
     */
    private function checkKeyword(string $body, string $keyword, string $matchType, bool $caseSensitive, array $config): array
    {
        $details = [
            'match_type' => $matchType,
            'searched_keyword' => $keyword,
        ];

        switch ($matchType) {
            case 'regex':
                $flags = $caseSensitive ? '' : 'i';
                $pattern = '/' . str_replace('/', '\/', $keyword) . '/' . $flags;
                $matches = [];
                $found = preg_match($pattern, $body, $matches) === 1;
                $details['regex_pattern'] = $pattern;
                $details['match_count'] = preg_match_all($pattern, $body);
                if ($found) {
                    $details['matched_text'] = $matches[0] ?? null;
                }
                break;

            case 'css_selector':
                $found = $this->checkCssSelector($body, $keyword, $config['selector_content'] ?? null);
                $details['selector'] = $keyword;
                break;

            case 'xpath':
                $found = $this->checkXPath($body, $keyword, $config['xpath_content'] ?? null);
                $details['xpath'] = $keyword;
                break;

            case 'not_contains':
                // Same as contains but inverted
            case 'contains':
            default:
                if ($caseSensitive) {
                    $found = strpos($body, $keyword) !== false;
                    $position = strpos($body, $keyword);
                } else {
                    $found = stripos($body, $keyword) !== false;
                    $position = stripos($body, $keyword);
                }
                
                $details['case_sensitive'] = $caseSensitive;
                $details['position'] = $position !== false ? $position : null;
                
                if ($position !== false) {
                    // Show context around the match
                    $contextStart = max(0, $position - 50);
                    $contextLength = min(100, strlen($body) - $contextStart);
                    $details['context'] = substr($body, $contextStart, $contextLength);
                }
                break;
        }

        return ['found' => $found, 'details' => $details];
    }

    /**
     * @param array<string, mixed>|null $expectedContent
     */
    private function checkCssSelector(string $html, string $selector, ?array $expectedContent): bool
    {
        // Basic CSS selector checking using DOMDocument
        // For production, you might want to use Symfony DomCrawler or similar
        if (!class_exists('DOMDocument')) {
            Log::warning('DOMDocument not available for CSS selector check');
            return false;
        }

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        @$dom->loadHTML($html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        
        // Convert simple CSS selectors to XPath
        $xpathQuery = $this->cssSelectorToXPath($selector);
        
        $elements = $xpath->query($xpathQuery);
        
        if ($elements === false || $elements->length === 0) {
            return false;
        }

        // If expected content provided, check if any element contains it
        if ($expectedContent) {
            foreach ($elements as $element) {
                $content = $element->textContent;
                if (stripos($content, $expectedContent['text'] ?? '') !== false) {
                    return true;
                }
            }
            return false;
        }

        return true;
    }

    /**
     * @param array<string, mixed>|null $expectedContent
     */
    private function checkXPath(string $html, string $xpathQuery, ?array $expectedContent): bool
    {
        if (!class_exists('DOMDocument')) {
            Log::warning('DOMDocument not available for XPath check');
            return false;
        }

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        @$dom->loadHTML($html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        $elements = $xpath->query($xpathQuery);
        
        if ($elements === false || $elements->length === 0) {
            return false;
        }

        if ($expectedContent) {
            foreach ($elements as $element) {
                $content = $element->textContent;
                if (stripos($content, $expectedContent['text'] ?? '') !== false) {
                    return true;
                }
            }
            return false;
        }

        return true;
    }

    private function cssSelectorToXPath(string $selector): string
    {
        // Very basic CSS to XPath conversion
        // For production, use a proper library like Symfony CssSelector
        
        // Handle ID selector
        if (str_starts_with($selector, '#')) {
            return "//*[@id='" . substr($selector, 1) . "']";
        }
        
        // Handle class selector
        if (str_starts_with($selector, '.')) {
            return "//*[contains(@class,'" . substr($selector, 1) . "')]";
        }
        
        // Handle element selector
        return "//{$selector}";
    }
}
