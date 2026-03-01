<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class OrganizationController extends Controller
{
    public function index()
    {
        $organizations = Auth::user()->organizations;
        return response()->json($organizations);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $slug = $this->generateSlug($validated['name']);

        $organization = Organization::create([
            'name' => $validated['name'],
            'slug' => $slug,
        ]);

        // Attach creator as owner
        $organization->users()->attach(Auth::id(), ['role' => 'owner']);

        // Create default status page
        $organization->statusPage()->create([
            'slug' => $slug,
            'title' => $validated['name'] . ' Status',
        ]);

        return response()->json($organization, 201);
    }

    public function show(string $id)
    {
        $organization = $this->getAuthorizedOrganization($id);
        return response()->json($organization);
    }

    public function update(Request $request, string $id)
    {
        $organization = $this->getAuthorizedOrganization($id, ['owner', 'admin']);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
        ]);

        $organization->update($validated);

        return response()->json($organization);
    }

    public function destroy(string $id)
    {
        $organization = $this->getAuthorizedOrganization($id, ['owner']);

        // Only owner can delete, and must be the only organization or transfer ownership first
        if ($organization->users()->count() > 1) {
            return response()->json([
                'error' => 'Cannot delete organization with multiple members. Remove all members first.'
            ], 403);
        }

        $organization->delete();

        return response()->json(['message' => 'Organization deleted']);
    }

    // Members
    public function members(string $id)
    {
        $organization = $this->getAuthorizedOrganization($id);

        $members = $organization->members()
            ->with('user')
            ->get()
            ->map(fn($member) => [
                'id' => $member->user->id,
                'name' => $member->user->name,
                'email' => $member->user->email,
                'role' => $member->role,
                'joined_at' => $member->created_at,
            ]);

        return response()->json($members);
    }

    public function inviteMember(Request $request, string $id)
    {
        $organization = $this->getAuthorizedOrganization($id, ['owner', 'admin']);

        if (!$organization->canAddMoreMembers()) {
            return response()->json([
                'error' => 'Member limit reached for this organization'
            ], 403);
        }

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'role' => 'in:admin,member',
        ]);

        $user = User::where('email', $validated['email'])->first();

        // Check if already a member
        if ($organization->users()->where('user_id', $user->id)->exists()) {
            return response()->json([
                'error' => 'User is already a member of this organization'
            ], 422);
        }

        $organization->users()->attach($user->id, [
            'role' => $validated['role'] ?? 'member'
        ]);

        return response()->json([
            'message' => 'Member invited successfully',
            'user' => $user,
            'role' => $validated['role'] ?? 'member'
        ]);
    }

    public function updateMember(Request $request, string $id, string $userId)
    {
        $organization = $this->getAuthorizedOrganization($id, ['owner']);

        $validated = $request->validate([
            'role' => 'required|in:owner,admin,member',
        ]);

        // Cannot change own role if owner (would leave organization without owner)
        if ($userId === Auth::id() && $validated['role'] !== 'owner') {
            $ownerCount = $organization->members()->where('role', 'owner')->count();
            if ($ownerCount <= 1) {
                return response()->json([
                    'error' => 'Cannot change role. Organization must have at least one owner.'
                ], 403);
            }
        }

        $organization->users()->updateExistingPivot($userId, [
            'role' => $validated['role']
        ]);

        return response()->json(['message' => 'Member role updated']);
    }

    public function removeMember(string $id, string $userId)
    {
        $organization = $this->getAuthorizedOrganization($id, ['owner', 'admin']);

        // Admins cannot remove owners
        $memberRole = $organization->members()->where('user_id', $userId)->value('role');
        $myRole = $organization->members()->where('user_id', Auth::id())->value('role');

        if ($memberRole === 'owner' && $myRole !== 'owner') {
            return response()->json([
                'error' => 'Only owners can remove other owners'
            ], 403);
        }

        // Cannot remove yourself if you're the only owner
        if ($userId === Auth::id() && $memberRole === 'owner') {
            $ownerCount = $organization->members()->where('role', 'owner')->count();
            if ($ownerCount <= 1) {
                return response()->json([
                    'error' => 'Cannot remove yourself. Transfer ownership first.'
                ], 403);
            }
        }

        $organization->users()->detach($userId);

        return response()->json(['message' => 'Member removed']);
    }

    private function generateSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (Organization::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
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
