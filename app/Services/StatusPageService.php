<?php

namespace App\Services;

use App\Models\CheckResult;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StatusPageService
{
    private const CACHE_TTL = 30; // seconds

    public function getStatusData(string $slug): ?array
    {
        $cacheKey = "status_page:{$slug}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($slug) {
            $statusPage = StatusPage::where('slug', $slug)
                ->with(['organization', 'monitors'])
                ->first();

            if (!$statusPage) {
                return null;
            }

            $organization = $statusPage->organization;
            $monitors = $statusPage->monitors;

            // Calculate overall status
            $downCount = $monitors->where('current_status', 'down')->count();
            $totalCount = $monitors->count();
            
            $overallStatus = match(true) {
                $totalCount === 0 => 'operational',
                $downCount === 0 => 'operational',
                $downCount < $totalCount / 2 => 'degraded',
                default => 'major_outage'
            };

            return [
                'organization' => [
                    'id' => $organization->id,
                    'name' => $organization->name,
                ],
                'title' => $statusPage->title,
                'description' => $statusPage->description,
                'logo_url' => $statusPage->logo_url,
                'overall_status' => $overallStatus,
                'updated_at' => now()->toIso8601String(),
                'monitors' => $monitors->map(fn(Monitor $monitor) => $this->formatMonitorData($monitor)),
                'active_incidents' => $this->getActiveIncidents($organization->id),
                'recent_incidents' => $this->getRecentIncidents($organization->id, 7),
            ];
        });
    }

    private function formatMonitorData(Monitor $monitor): array
    {
        return [
            'id' => $monitor->id,
            'name' => $monitor->name,
            'status' => $monitor->current_status,
            'uptime_24h' => $this->calculateUptime($monitor, 24),
            'uptime_7d' => $this->calculateUptime($monitor, 7 * 24),
            'uptime_30d' => $this->calculateUptime($monitor, 30 * 24),
            'last_checked' => $monitor->last_checked_at?->toIso8601String(),
            'response_time_ms' => $monitor->latestResult?->response_time_ms,
        ];
    }

    public function calculateUptime(Monitor $monitor, int $hours): float
    {
        $cacheKey = "uptime:{$monitor->id}:{$hours}h";
        
        return Cache::remember($cacheKey, 300, function () use ($monitor, $hours) {
            $since = now()->subHours($hours);
            
            $stats = CheckResult::where('monitor_id', $monitor->id)
                ->where('checked_at', '>=', $since)
                ->selectRaw('
                    COUNT(*) as total,
                    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as up_count
                ', ['up'])
                ->first();

            if (!$stats || $stats->total == 0) {
                return 100.0;
            }

            return round(($stats->up_count / $stats->total) * 100, 2);
        });
    }

    private function getActiveIncidents(string $organizationId): array
    {
        return Incident::where('organization_id', $organizationId)
            ->whereIn('status', ['open', 'investigating', 'identified', 'monitoring'])
            ->with(['updates', 'monitor'])
            ->orderBy('started_at', 'desc')
            ->get()
            ->map(fn(Incident $incident) => [
                'id' => $incident->id,
                'title' => $incident->title,
                'status' => $incident->status,
                'severity' => $incident->severity,
                'affected_monitor' => $incident->monitor?->name,
                'started_at' => $incident->started_at->toIso8601String(),
                'duration_minutes' => $incident->resolved_at 
                    ? $incident->started_at->diffInMinutes($incident->resolved_at)
                    : $incident->started_at->diffInMinutes(now()),
                'updates' => $incident->updates->map(fn($update) => [
                    'status' => $update->status,
                    'message' => $update->message,
                    'is_system' => $update->isSystemUpdate(),
                    'time' => $update->created_at->toIso8601String(),
                ]),
            ])
            ->toArray();
    }

    private function getRecentIncidents(string $organizationId, int $days): array
    {
        return Incident::where('organization_id', $organizationId)
            ->where('status', 'resolved')
            ->where('started_at', '>=', now()->subDays($days))
            ->with('monitor')
            ->orderBy('started_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn(Incident $incident) => [
                'id' => $incident->id,
                'title' => $incident->title,
                'status' => $incident->status,
                'affected_monitor' => $incident->monitor?->name,
                'started_at' => $incident->started_at->toIso8601String(),
                'resolved_at' => $incident->resolved_at?->toIso8601String(),
                'duration_minutes' => $incident->durationInMinutes(),
            ])
            ->toArray();
    }

    public function invalidateCache(string $organizationSlug): void
    {
        Cache::forget("status_page:{$organizationSlug}");
    }

    public function getOverallUptime(string $organizationId, int $days = 30): float
    {
        $monitorIds = Monitor::where('organization_id', $organizationId)->pluck('id');
        
        if ($monitorIds->isEmpty()) {
            return 100.0;
        }

        $since = now()->subDays($days);

        $stats = CheckResult::whereIn('monitor_id', $monitorIds)
            ->where('checked_at', '>=', $since)
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as up_count
            ', ['up'])
            ->first();

        if (!$stats || $stats->total == 0) {
            return 100.0;
        }

        return round(($stats->up_count / $stats->total) * 100, 2);
    }
}
