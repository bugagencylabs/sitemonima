<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IncidentController extends Controller
{
    public function index(Request $request, string $organizationId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId);

        $validated = $request->validate([
            'monitor_id' => 'nullable|exists:monitors,id',
            'status' => 'nullable|in:open,investigating,identified,monitoring,resolved',
        ]);

        $query = $organization->incidents()
            ->with(['monitor', 'updates.user'])
            ->orderBy('started_at', 'desc');

        if ($request->has('monitor_id')) {
            $query->where('monitor_id', $validated['monitor_id']);
        }

        if ($request->has('status')) {
            $query->where('status', $validated['status']);
        }

        $incidents = $query->paginate(20);

        return response()->json($incidents);
    }

    public function show(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId);

        $incident = $organization->incidents()
            ->with(['monitor', 'updates.user', 'resolver'])
            ->findOrFail($id);

        return response()->json($incident);
    }

    public function addUpdate(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $incident = $organization->incidents()->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:investigating,identified,monitoring,resolved',
            'message' => 'required|string|max:2000',
        ]);

        $update = $incident->updates()->create([
            'status' => $validated['status'],
            'message' => $validated['message'],
            'user_id' => Auth::id(),
        ]);

        // Update incident status if changed
        if ($incident->status !== $validated['status']) {
            $incident->update(['status' => $validated['status']]);

            // If resolved, set resolved_at
            if ($validated['status'] === 'resolved') {
                $incident->update([
                    'resolved_at' => now(),
                    'resolved_by' => Auth::id(),
                ]);

                // Update monitor status back to up
                $incident->monitor->update(['current_status' => 'up']);
            }
        }

        return response()->json($update, 201);
    }

    public function resolve(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $incident = $organization->incidents()->findOrFail($id);

        $incident->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolved_by' => Auth::id(),
        ]);

        // Add resolution update
        $incident->updates()->create([
            'status' => 'resolved',
            'message' => 'The issue has been resolved.',
            'user_id' => Auth::id(),
        ]);

        // Update monitor status
        $incident->monitor->update(['current_status' => 'up']);

        return response()->json($incident);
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
