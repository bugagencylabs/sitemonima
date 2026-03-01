<?php

namespace App\Jobs;

use App\Models\CheckResult;
use App\Models\Monitor;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class PerformMonitorCheck implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 60;

    public function __construct(
        public Monitor $monitor,
        public Carbon $scheduledAt
    ) {}

    public function handle(): void
    {
        // Deduplication: Skip if already processed
        $cacheKey = "check:completed:{$this->uniqueId()}";
        if (Redis::exists($cacheKey)) {
            Log::info("Skipping duplicate check", ['monitor' => $this->monitor->id]);
            return;
        }

        $startTime = microtime(true);
        
        $result = new CheckResult([
            'monitor_id' => $this->monitor->id,
            'checked_at' => now(),
        ]);

        try {
            $client = new Client([
                'timeout' => $this->monitor->timeout_seconds,
                'connect_timeout' => min(10, intval($this->monitor->timeout_seconds / 2)),
                'verify' => true,
                'allow_redirects' => ['max' => 5, 'strict' => true, 'referer' => true],
                'http_errors' => false, // Don't throw on 4xx/5xx
            ]);

            $options = [];
            
            // Add headers if configured
            if ($this->monitor->headers && is_array($this->monitor->headers)) {
                $options['headers'] = $this->monitor->headers;
            }
            
            // Add body for POST/PUT
            if (in_array($this->monitor->method, ['POST', 'PUT']) && $this->monitor->body) {
                $options['body'] = $this->monitor->body;
            }

            $response = $client->request($this->monitor->method ?? 'GET', $this->monitor->target, $options);

            $result->status_code = $response->getStatusCode();
            $result->response_time_ms = round((microtime(true) - $startTime) * 1000);
            
            // Capture response body snippet (first 500 chars)
            $body = $response->getBody()->getContents();
            $result->response_body_snippet = substr($body, 0, 500);

            // Validate against expected status codes
            $expected = $this->monitor->expected_status_codes ?? [200];
            if (in_array($result->status_code, $expected)) {
                $result->status = 'up';
            } else {
                $result->status = 'down';
                $result->error_message = "Unexpected status code: {$result->status_code}";
            }

        } catch (ConnectException $e) {
            $result->status = 'timeout';
            $result->error_message = 'Connection timeout: ' . $e->getMessage();
            $result->response_time_ms = $this->monitor->timeout_seconds * 1000;
            Log::warning("Monitor check timeout", ['monitor' => $this->monitor->id, 'error' => $e->getMessage()]);

        } catch (RequestException $e) {
            $result->status = 'error';
            $result->error_message = 'Request error: ' . $e->getMessage();
            $result->response_time_ms = round((microtime(true) - $startTime) * 1000);
            Log::error("Monitor check request error", ['monitor' => $this->monitor->id, 'error' => $e->getMessage()]);

        } catch (\Exception $e) {
            $result->status = 'error';
            $result->error_message = 'Internal error: ' . $e->getMessage();
            Log::error("Monitor check internal error", ['monitor' => $this->monitor->id, 'error' => $e->getMessage()]);
        }

        // Persist result
        $result->save();

        // Mark as completed (Redis dedup - 5 min TTL)
        Redis::setex($cacheKey, 300, '1');

        // Update monitor status cache for fast alerting
        $this->updateMonitorStatus($result);

        // Dispatch result processing (async)
        ProcessCheckResult::dispatch($result)->onQueue('results');

        Log::info("Monitor check completed", [
            'monitor' => $this->monitor->id,
            'status' => $result->status,
            'response_time' => $result->response_time_ms
        ]);
    }

    private function updateMonitorStatus(CheckResult $result): void
    {
        // Update monitor timestamps
        $this->monitor->last_checked_at = now();
        $this->monitor->save();

        // Cache recent results for consecutive failure detection
        $key = "monitor:{$this->monitor->id}:recent";
        Redis::lpush($key, json_encode([
            'status' => $result->status,
            'time' => now()->toIso8601String()
        ]));
        Redis::ltrim($key, 0, 9); // Keep last 10
        Redis::expire($key, 3600); // 1 hour TTL
    }

    private function uniqueId(): string
    {
        return 'check:' . $this->monitor->id . ':' . $this->scheduledAt->toIso8601String();
    }
}
