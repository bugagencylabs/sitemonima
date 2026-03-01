<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Monitor;
use App\Models\Organization;
use App\Services\StatusPageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonitorController extends Controller
{
    public function __construct(
        private StatusPageService $statusPageService
    ) {}

    public function index(Request $request, string $organizationId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId);

        $monitors = $organization->monitors()
            ->with('latestResult')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($monitors);
    }

    public function store(Request $request, string $organizationId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        if (!$organization->canAddMoreMonitors()) {
            return response()->json([
                'error' => 'Monitor limit reached for this organization'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:http,https,ping,tcp,udp,dns',
            'target' => 'required|string|max:2048',
            'method' => 'in:GET,POST,PUT,DELETE,HEAD',
            'headers' => 'nullable|array',
            'body' => 'nullable|string',
            'interval_minutes' => 'in:1,5,15,30,60',
            'timeout_seconds' => 'integer|min:5|max:60',
            'expected_status_codes' => 'array',
            'expected_status_codes.*' => 'integer',
            'consecutive_threshold' => 'integer|min:1|max:5',
            'enabled' => 'boolean',
        ]);

        $monitor = $organization->monitors()->create([
            ...$validated,
            'current_status' => 'pending',
            'next_check_at' => now(),
        ]);

        // Invalidate status page cache
        $this->statusPageService->invalidateCache($organization->slug);

        return response()->json($monitor, 201);
    }

    public function show(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId);

        $monitor = $organization->monitors()
            ->with(['latestResult', 'notificationChannels'])
            ->findOrFail($id);

        return response()->json($monitor);
    }

    public function update(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $monitor = $organization->monitors()->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:http,https,ping,tcp,udp,dns',
            'target' => 'sometimes|string|max:2048',
            'method' => 'sometimes|in:GET,POST,PUT,DELETE,HEAD',
            'headers' => 'nullable|array',
            'body' => 'nullable|string',
            'interval_minutes' => 'sometimes|in:1,5,15,30,60',
            'timeout_seconds' => 'sometimes|integer|min:5|max:60',
            'expected_status_codes' => 'sometimes|array',
            'expected_status_codes.*' => 'integer',
            'consecutive_threshold' => 'sometimes|integer|min:1|max:5',
            'enabled' => 'sometimes|boolean',
        ]);

        $monitor->update($validated);

        // Invalidate status page cache
        $this->statusPageService->invalidateCache($organization->slug);

        return response()->json($monitor);
    }

    public function destroy(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $monitor = $organization->monitors()->findOrFail($id);
        $monitor->delete();

        // Invalidate status page cache
        $this->statusPageService->invalidateCache($organization->slug);

        return response()->json(['message' => 'Monitor deleted']);
    }

    public function results(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId);

        $monitor = $organization->monitors()->findOrFail($id);

        $validated = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'limit' => 'nullable|integer|min:1|max:1000',
        ]);

        $query = $monitor->checkResults();

        if ($request->has('from')) {
            $query->where('checked_at', '>=', $validated['from']);
        }

        if ($request->has('to')) {
            $query->where('checked_at', '<=', $validated['to']);
        }

        $results = $query->limit($validated['limit'] ?? 100)
            ->orderBy('checked_at', 'desc')
            ->get();

        return response()->json($results);
    }

    public function stats(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId);

        $monitor = $organization->monitors()->findOrFail($id);

        $validated = $request->validate([
            'period' => 'in:24h,7d,30d',
        ]);

        $hours = match($validated['period'] ?? '24h') {
            '24h' => 24,
            '7d' => 7 * 24,
            '30d' => 30 * 24,
        };

        return response()->json([
            'monitor_id' => $monitor->id,
            'period' => $validated['period'] ?? '24h',
            'uptime_percent' => $this->statusPageService->calculateUptime($monitor, $hours),
        ]);
    }

    public function pause(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $monitor = $organization->monitors()->findOrFail($id);
        $monitor->update(['enabled' => false]);

        return response()->json($monitor);
    }

    public function resume(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $monitor = $organization->monitors()->findOrFail($id);
        $monitor->update([
            'enabled' => true,
            'next_check_at' => now(),
        ]);

        return response()->json($monitor);
    }

    private function getAuthorizedOrganization(string $organizationId, array $roles = ['owner', 'admin', 'member'])
    {
        $user = Auth::user();

        $organization = Organization::whereHas('users', function ($query) use ($user, $roles) {
            $query->where('user_id', $user->id)
                ->whereIn('role', $roles);
        })->findOrFail($organizationId);

        return $organization;
    }
}
