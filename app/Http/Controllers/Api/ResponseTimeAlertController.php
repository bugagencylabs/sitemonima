<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Monitor;
use App\Models\ResponseTimeAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResponseTimeAlertController extends Controller
{
    public function index(string $organizationId): JsonResponse
    {
        $this->authorize('view', $organizationId);

        $alerts = ResponseTimeAlert::where('organization_id', $organizationId)
            ->with('monitor:id,name,target,current_status')
            ->paginate(50);

        return response()->json([
            'data' => $alerts->items(),
            'meta' => [
                'current_page' => $alerts->currentPage(),
                'last_page' => $alerts->lastPage(),
                'per_page' => $alerts->perPage(),
                'total' => $alerts->total(),
            ]
        ]);
    }

    public function show(string $organizationId, string $monitorId): JsonResponse
    {
        $this->authorize('view', $organizationId);

        // Verify monitor belongs to organization
        $monitor = Monitor::where('organization_id', $organizationId)
            ->findOrFail($monitorId);

        $alert = ResponseTimeAlert::where('monitor_id', $monitorId)
            ->with('monitor:id,name,target,current_status')
            ->first();

        if (!$alert) {
            return response()->json([
                'data' => null,
                'message' => 'No response time alert configured for this monitor'
            ]);
        }

        return response()->json(['data' => $alert]);
    }

    public function store(Request $request, string $organizationId, string $monitorId): JsonResponse
    {
        $this->authorize('update', $organizationId);

        // Verify monitor belongs to organization
        $monitor = Monitor::where('organization_id', $organizationId)
            ->findOrFail($monitorId);

        $validated = $request->validate([
            'threshold_ms' => 'required|integer|min:1|max:60000', // Max 60 seconds
            'breach_threshold' => 'integer|min:1|max:10', // Number of consecutive breaches
        ]);

        $alert = ResponseTimeAlert::updateOrCreate(
            ['monitor_id' => $monitorId],
            [
                'organization_id' => $organizationId,
                'threshold_ms' => $validated['threshold_ms'],
                'breach_threshold' => $validated['breach_threshold'] ?? 3,
                'consecutive_breaches' => 0,
                'is_active' => false,
            ]
        );

        // Also update the monitor's default threshold
        $monitor->update(['response_time_alert_ms' => $validated['threshold_ms']]);

        return response()->json([
            'message' => 'Response time alert configured successfully',
            'data' => $alert->load('monitor:id,name,target')
        ], 201);
    }

    public function update(Request $request, string $organizationId, string $monitorId): JsonResponse
    {
        $this->authorize('update', $organizationId);

        // Verify monitor belongs to organization
        $monitor = Monitor::where('organization_id', $organizationId)
            ->findOrFail($monitorId);

        $alert = ResponseTimeAlert::where('monitor_id', $monitorId)->firstOrFail();

        $validated = $request->validate([
            'threshold_ms' => 'sometimes|integer|min:1|max:60000',
            'breach_threshold' => 'sometimes|integer|min:1|max:10',
        ]);

        $alert->update($validated);

        // Update monitor's default threshold if changed
        if (isset($validated['threshold_ms'])) {
            $monitor->update(['response_time_alert_ms' => $validated['threshold_ms']]);
        }

        return response()->json([
            'message' => 'Response time alert updated successfully',
            'data' => $alert->fresh()->load('monitor:id,name,target')
        ]);
    }

    public function destroy(string $organizationId, string $monitorId): JsonResponse
    {
        $this->authorize('update', $organizationId);

        // Verify monitor belongs to organization
        $monitor = Monitor::where('organization_id', $organizationId)
            ->findOrFail($monitorId);

        $alert = ResponseTimeAlert::where('monitor_id', $monitorId)->firstOrFail();
        $alert->delete();

        // Clear monitor's default threshold
        $monitor->update(['response_time_alert_ms' => null]);

        return response()->json(['message' => 'Response time alert removed successfully']);
    }

    public function activeAlerts(string $organizationId): JsonResponse
    {
        $this->authorize('view', $organizationId);

        $activeAlerts = ResponseTimeAlert::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->with('monitor:id,name,target,current_status')
            ->get();

        return response()->json([
            'data' => $activeAlerts,
            'count' => $activeAlerts->count(),
        ]);
    }

    public function stats(string $organizationId): JsonResponse
    {
        $this->authorize('view', $organizationId);

        $stats = ResponseTimeAlert::where('organization_id', $organizationId)
            ->selectRaw('
                COUNT(*) as total_alerts,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_alerts,
                AVG(threshold_ms) as avg_threshold,
                MAX(consecutive_breaches) as max_breaches
            ')
            ->first();

        $monitorsWithAlerts = Monitor::where('organization_id', $organizationId)
            ->whereHas('responseTimeAlert')
            ->count();

        $monitorsWithoutAlerts = Monitor::where('organization_id', $organizationId)
            ->whereDoesntHave('responseTimeAlert')
            ->count();

        return response()->json([
            'data' => [
                'total_configured' => $stats->total_alerts,
                'currently_active' => $stats->active_alerts,
                'average_threshold_ms' => round($stats->avg_threshold ?? 0, 2),
                'highest_breach_count' => $stats->max_breaches ?? 0,
                'monitors_with_alerts' => $monitorsWithAlerts,
                'monitors_without_alerts' => $monitorsWithoutAlerts,
            ]
        ]);
    }
}
