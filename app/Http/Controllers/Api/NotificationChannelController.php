<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationChannel;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationChannelController extends Controller
{
    public function index(Request $request, string $organizationId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId);

        $channels = $organization->notificationChannels()
            ->with('monitors')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($channels);
    }

    public function store(Request $request, string $organizationId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'in:email,slack,discord,webhook',
            'config' => 'required|array',
            'is_enabled' => 'boolean',
        ]);

        // Validate config based on type
        $this->validateConfig($validated['type'], $validated['config']);

        $channel = $organization->notificationChannels()->create($validated);

        return response()->json($channel, 201);
    }

    public function show(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId);

        $channel = $organization->notificationChannels()
            ->with('monitors')
            ->findOrFail($id);

        return response()->json($channel);
    }

    public function update(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $channel = $organization->notificationChannels()->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'config' => 'sometimes|array',
            'is_enabled' => 'sometimes|boolean',
        ]);

        if (isset($validated['config'])) {
            $this->validateConfig($channel->type, $validated['config']);
        }

        $channel->update($validated);

        return response()->json($channel);
    }

    public function destroy(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $channel = $organization->notificationChannels()->findOrFail($id);
        $channel->delete();

        return response()->json(['message' => 'Notification channel deleted']);
    }

    public function attachMonitor(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $channel = $organization->notificationChannels()->findOrFail($id);

        $validated = $request->validate([
            'monitor_id' => 'required|exists:monitors,id',
            'on_up' => 'boolean',
            'on_down' => 'boolean',
        ]);

        // Verify monitor belongs to organization
        $monitor = $organization->monitors()->findOrFail($validated['monitor_id']);

        $channel->monitors()->syncWithoutDetaching([
            $monitor->id => [
                'on_up' => $validated['on_up'] ?? true,
                'on_down' => $validated['on_down'] ?? true,
            ]
        ]);

        return response()->json(['message' => 'Monitor attached to notification channel']);
    }

    public function detachMonitor(Request $request, string $organizationId, string $id, string $monitorId)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $channel = $organization->notificationChannels()->findOrFail($id);

        // Verify monitor belongs to organization
        $organization->monitors()->findOrFail($monitorId);

        $channel->monitors()->detach($monitorId);

        return response()->json(['message' => 'Monitor detached from notification channel']);
    }

    public function test(Request $request, string $organizationId, string $id)
    {
        $organization = $this->getAuthorizedOrganization($organizationId, ['admin']);

        $channel = $organization->notificationChannels()->findOrFail($id);

        // Dispatch test notification
        $testIncident = new \App\Models\Incident([
            'monitor_id' => $organization->monitors()->first()?->id,
            'organization_id' => $organization->id,
            'started_at' => now(),
            'title' => 'Test Alert',
            'description' => 'This is a test notification from Site Monitor',
            'status' => 'open',
        ]);

        match ($channel->type) {
            'email' => \App\Jobs\SendEmailNotification::dispatch($channel, $testIncident, 'down'),
            'slack' => \App\Jobs\SendSlackNotification::dispatch($channel, $testIncident, 'down'),
            'discord' => \App\Jobs\SendDiscordNotification::dispatch($channel, $testIncident, 'down'),
            default => null
        };

        return response()->json(['message' => 'Test notification dispatched']);
    }

    private function validateConfig(string $type, array $config): void
    {
        $rules = match ($type) {
            'email' => ['email' => 'required|email'],
            'slack', 'discord', 'webhook' => ['webhook_url' => 'required|url'],
            default => [],
        };

        validator(['config' => $config], ['config' => 'array'] + $rules)->validate();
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
