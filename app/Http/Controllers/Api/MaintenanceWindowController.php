<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MaintenanceWindowController extends Controller
{
    public function index(Request $request, string $organizationId): JsonResponse
    {
        $this->authorize('view', $organizationId);

        $query = MaintenanceWindow::where('organization_id', $organizationId)
            ->with(['monitors:id,name', 'createdBy:id,name,email']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by current
        if ($request->boolean('current')) {
            $query->where('starts_at', '<=', now())
                  ->where('ends_at', '>=', now());
        }

        // Filter by upcoming
        if ($request->boolean('upcoming')) {
            $query->where('starts_at', '>', now());
        }

        $windows = $query->orderBy('starts_at', 'desc')->paginate($request->per_page ?? 20);

        return response()->json([
            'data' => $windows->items(),
            'meta' => [
                'current_page' => $windows->currentPage(),
                'last_page' => $windows->lastPage(),
                'per_page' => $windows->perPage(),
                'total' => $windows->total(),
            ]
        ]);
    }

    public function store(Request $request, string $organizationId): JsonResponse
    {
        $this->authorize('update', $organizationId);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'starts_at' => 'required|date|after:now',
            'ends_at' => 'required|date|after:starts_at',
            'monitor_ids' => 'nullable|array',
            'monitor_ids.*' => 'exists:monitors,id',
            'suppress_notifications' => 'boolean',
            'timezone' => 'nullable|string|timezone',
        ]);

        $window = MaintenanceWindow::create([
            'organization_id' => $organizationId,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'status' => 'scheduled',
            'created_by' => Auth::id(),
            'suppress_notifications' => $validated['suppress_notifications'] ?? true,
            'timezone' => $validated['timezone'] ?? config('app.timezone'),
        ]);

        // Attach monitors if specified
        if (!empty($validated['monitor_ids'])) {
            // Verify monitors belong to this organization
            $validMonitorIds = Monitor::where('organization_id', $organizationId)
                ->whereIn('id', $validated['monitor_ids'])
                ->pluck('id');
            
            $window->monitors()->attach($validMonitorIds);
        }

        return response()->json([
            'message' => 'Maintenance window created successfully',
            'data' => $window->load(['monitors:id,name', 'createdBy:id,name,email'])
        ], 201);
    }

    public function show(string $organizationId, string $id): JsonResponse
    {
        $this->authorize('view', $organizationId);

        $window = MaintenanceWindow::where('organization_id', $organizationId)
            ->with(['monitors:id,name,target,current_status', 'createdBy:id,name,email'])
            ->findOrFail($id);

        return response()->json(['data' => $window]);
    }

    public function update(Request $request, string $organizationId, string $id): JsonResponse
    {
        $this->authorize('update', $organizationId);

        $window = MaintenanceWindow::where('organization_id', $organizationId)
            ->where('status', 'scheduled') // Can only update scheduled windows
            ->findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'starts_at' => 'sometimes|date|after:now',
            'ends_at' => 'sometimes|date|after:starts_at',
            'monitor_ids' => 'nullable|array',
            'monitor_ids.*' => 'exists:monitors,id',
            'suppress_notifications' => 'boolean',
        ]);

        $window->update($validated);

        // Update monitors if specified
        if (isset($validated['monitor_ids'])) {
            $validMonitorIds = Monitor::where('organization_id', $organizationId)
                ->whereIn('id', $validated['monitor_ids'])
                ->pluck('id');
            
            $window->monitors()->sync($validMonitorIds);
        }

        return response()->json([
            'message' => 'Maintenance window updated successfully',
            'data' => $window->fresh(['monitors:id,name', 'createdBy:id,name,email'])
        ]);
    }

    public function destroy(string $organizationId, string $id): JsonResponse
    {
        $this->authorize('update', $organizationId);

        $window = MaintenanceWindow::where('organization_id', $organizationId)
            ->whereIn('status', ['scheduled', 'cancelled']) // Can only delete scheduled or cancelled windows
            ->findOrFail($id);

        $window->delete();

        return response()->json(['message' => 'Maintenance window deleted successfully']);
    }

    public function cancel(Request $request, string $organizationId, string $id): JsonResponse
    {
        $this->authorize('update', $organizationId);

        $window = MaintenanceWindow::where('organization_id', $organizationId)
            ->whereIn('status', ['scheduled', 'active'])
            ->findOrFail($id);

        $validated = $request->validate([
            'reason' => 'nullable|string',
        ]);

        $window->update([
            'status' => 'cancelled',
            'actual_ended_at' => now(),
        ]);

        return response()->json([
            'message' => 'Maintenance window cancelled successfully',
            'data' => $window->fresh()
        ]);
    }

    public function current(string $organizationId): JsonResponse
    {
        $this->authorize('view', $organizationId);

        $activeWindows = MaintenanceWindow::where('organization_id', $organizationId)
            ->whereIn('status', ['scheduled', 'active'])
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->with(['monitors:id,name,current_status'])
            ->get();

        $affectedMonitorIds = [];
        foreach ($activeWindows as $window) {
            if ($window->monitors->isEmpty()) {
                // All monitors affected
                $affectedMonitorIds = ['*'];
                break;
            }
            foreach ($window->monitors as $monitor) {
                $affectedMonitorIds[] = $monitor->id;
            }
        }

        return response()->json([
            'data' => [
                'in_maintenance' => $activeWindows->isNotEmpty(),
                'windows' => $activeWindows,
                'affected_monitor_ids' => array_unique($affectedMonitorIds),
                'suppress_notifications' => $activeWindows->every('suppress_notifications', true),
            ]
        ]);
    }
}
