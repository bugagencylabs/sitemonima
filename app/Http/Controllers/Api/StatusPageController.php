<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\StatusPage;
use App\Services\StatusPageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StatusPageController extends Controller
{
    public function __construct(
        private StatusPageService $statusPageService
    ) {}

    public function show(Request $request, string $organizationId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId);

        $statusPage = $organization->statusPage()
            ->with(['monitors'])
            ->firstOrFail();

        return response()->json($statusPage);
    }

    public function update(Request $request, string $organizationId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $statusPage = $organization->statusPage()->firstOrFail();

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:1000',
            'logo_url' => 'nullable|url',
            'is_public' => 'sometimes|boolean',
            'custom_css' => 'nullable|string',
        ]);

        $statusPage->update($validated);

        // Invalidate cache
        $this->statusPageService->invalidateCache($organization->slug);

        return response()->json($statusPage);
    }

    public function addMonitor(Request $request, string $organizationId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $validated = $request->validate([
            'monitor_id' => 'required|exists:monitors,id',
            'display_order' => 'integer|min:0',
            'show_uptime' => 'boolean',
        ]);

        $statusPage = $organization->statusPage()->firstOrFail();

        // Verify monitor belongs to organization
        $monitor = $organization->monitors()->findOrFail($validated['monitor_id']);

        $statusPage->monitors()->syncWithoutDetaching([
            $monitor->id => [
                'display_order' => $validated['display_order'] ?? 0,
                'show_uptime' => $validated['show_uptime'] ?? true,
            ]
        ]);

        // Invalidate cache
        $this->statusPageService->invalidateCache($organization->slug);

        return response()->json(['message' => 'Monitor added to status page']);
    }

    public function removeMonitor(Request $request, string $organizationId, string $monitorId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $statusPage = $organization->statusPage()->firstOrFail();

        // Verify monitor belongs to organization
        $organization->monitors()->findOrFail($monitorId);

        $statusPage->monitors()->detach($monitorId);

        // Invalidate cache
        $this->statusPageService->invalidateCache($organization->slug);

        return response()->json(['message' => 'Monitor removed from status page']);
    }

    public function reorderMonitors(Request $request, string $organizationId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $validated = $request->validate([
            'monitors' => 'required|array',
            'monitors.*.id' => 'required|exists:monitors,id',
            'monitors.*.order' => 'required|integer|min:0',
        ]);

        $statusPage = $organization->statusPage()->firstOrFail();

        foreach ($validated['monitors'] as $item) {
            $statusPage->monitors()->updateExistingPivot($item['id'], [
                'display_order' => $item['order']
            ]);
        }

        // Invalidate cache
        $this->statusPageService->invalidateCache($organization->slug);

        return response()->json(['message' => 'Monitors reordered']);
    }

    // Public endpoint - no auth required
    public function publicShow(Request $request, string $slug)
    {
        $data = $this->statusPageService->getStatusData($slug);

        if (!$data) {
            return response()->json(['error' => 'Status page not found'], 404);
        }

        // Check if public
        $statusPage = StatusPage::where('slug', $slug)->first();
        if (!$statusPage->is_public) {
            return response()->json(['error' => 'Status page is private'], 403);
        }

        return response()->json($data);
    }

    private function getAuthorizedOrganization(string $organizationId, array $roles = ['owner', 'admin', 'member'])
    {
        $user = Auth::user();

        return Organization::whereHas('users', function ($query) use ($user, $roles) {
            $query->where('user_id', $user->id)
                ->whereIn('role', $roles);
        })->findOrFail($organizationId);
    }
}
