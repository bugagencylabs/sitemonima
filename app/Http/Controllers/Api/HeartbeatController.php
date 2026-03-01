<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Monitor;
use Domain\Monitoring\Application\UseCases\PerformHeartbeatCheckUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HeartbeatController extends Controller
{
    public function __construct(
        private readonly PerformHeartbeatCheckUseCase $heartbeatUseCase
    ) {
    }

    /**
     * Receive a heartbeat ping
     * 
     * POST /api/heartbeat/{monitorId}
     */
    public function ping(Request $request, string $monitorId): JsonResponse
    {
        // Validate the monitor exists and is of type 'heartbeat'
        $monitor = Monitor::where('id', $monitorId)
            ->where('type', 'heartbeat')
            ->first();

        if (!$monitor) {
            return response()->json([
                'error' => 'Monitor not found or not a heartbeat monitor'
            ], 404);
        }

        // Validate ping key if configured
        $config = $monitor->config ?? [];
        if (!empty($config['ping_key'])) {
            $providedKey = $request->header('X-Ping-Key') || $request->input('ping_key');
            if ($providedKey !== $config['ping_key']) {
                return response()->json([
                    'error' => 'Invalid ping key'
                ], 403);
            }
        }

        // Record the heartbeat
        $this->heartbeatUseCase->recordHeartbeat($monitorId, [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'payload' => $request->all(),
        ]);

        return response()->json([
            'message' => 'Heartbeat recorded',
            'monitor' => $monitor->name,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get heartbeat status
     * 
     * GET /api/heartbeat/{monitorId}/status
     */
    public function status(string $monitorId): JsonResponse
    {
        $monitor = Monitor::findOrFail($monitorId);

        $lastHeartbeat = Cache::get("heartbeat:{$monitorId}");
        $metadata = Cache::get("heartbeat:{$monitorId}:metadata");

        if (!$lastHeartbeat) {
            return response()->json([
                'monitor' => $monitor->name,
                'status' => 'unknown',
                'message' => 'No heartbeat received yet',
            ]);
        }

        $config = $monitor->config ?? [];
        $expectedInterval = $config['expected_interval_minutes'] ?? 1;
        $gracePeriod = $config['grace_period_minutes'] ?? 5;
        
        $lastHeartbeatTime = (int) $lastHeartbeat;
        $now = time();
        $timeSinceLastHeartbeat = ($now - $lastHeartbeatTime) / 60;
        $maxAllowedInterval = $expectedInterval + $gracePeriod;

        $isHealthy = $timeSinceLastHeartbeat <= $maxAllowedInterval;

        return response()->json([
            'monitor' => $monitor->name,
            'status' => $isHealthy ? 'healthy' : 'missed',
            'last_heartbeat' => [
                'timestamp' => date('Y-m-d H:i:s', $lastHeartbeatTime),
                'minutes_ago' => round($timeSinceLastHeartbeat, 2),
            ],
            'next_expected' => date('Y-m-d H:i:s', $lastHeartbeatTime + ($expectedInterval * 60)),
            'metadata' => $metadata,
        ]);
    }

    /**
     * Get heartbeat monitoring code examples
     * 
     * GET /api/heartbeat/{monitorId}/examples
     */
    public function examples(string $monitorId): JsonResponse
    {
        $monitor = Monitor::findOrFail($monitorId);
        $pingUrl = url("/api/heartbeat/{$monitorId}");
        $config = $monitor->config ?? [];
        $pingKey = $config['ping_key'] ?? null;

        $headers = $pingKey ? "-H 'X-Ping-Key: {$pingKey}'" : '';

        $examples = [
            'curl' => "curl -X POST {$headers} {$pingUrl}",
            'wget' => "wget --post-data='' {$headers} {$pingUrl} -O /dev/null",
            'python' => "import requests\n" .
                "requests.post('{$pingUrl}'" . ($pingKey ? ", headers={'X-Ping-Key': '{$pingKey}'}" : '') . ")",
            'nodejs' => "fetch('{$pingUrl}', { method: 'POST'" . ($pingKey ? ", headers: { 'X-Ping-Key': '{$pingKey}' }" : '') . " });",
            'php' => "<?php\n" .
                "\$ch = curl_init('{$pingUrl}');\n" .
                "curl_setopt(\$ch, CURLOPT_POST, true);\n" .
                ($pingKey ? "curl_setopt(\$ch, CURLOPT_HTTPHEADER, ['X-Ping-Key: {$pingKey}']);\n" : '') .
                "curl_exec(\$ch);",
            'ruby' => "require 'net/http'\n" .
                "uri = URI('#{$pingUrl}')\n" .
                "req = Net::HTTP::Post.new(uri)" . ($pingKey ? "\nreq['X-Ping-Key'] = '#{$pingKey}'" : '') . "\n" .
                "Net::HTTP.start(uri.hostname, uri.port, use_ssl: uri.scheme == 'https') { |http| http.request(req) }",
        ];

        return response()->json([
            'monitor' => $monitor->name,
            'ping_url' => $pingUrl,
            'examples' => $examples,
        ]);
    }
}
