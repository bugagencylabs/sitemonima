<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin Billing Controller
 * 
 * Provides system administrators with comprehensive billing management
 * capabilities including subscription management, payment tracking,
 * revenue reporting, and organization billing operations.
 */
class AdminBillingController extends Controller
{
    /**
     * Get billing dashboard overview
     * 
     * Returns key metrics and statistics for the billing system
     */
    public function dashboard()
    {
        $metrics = [
            'total_revenue' => [
                'today' => $this->getRevenueForPeriod(1),
                'this_week' => $this->getRevenueForPeriod(7),
                'this_month' => $this->getRevenueForPeriod(30),
                'this_year' => $this->getRevenueForPeriod(365),
                'all_time' => $this->getRevenueForPeriod(null),
            ],
            'subscriptions' => [
                'total' => Subscription::count(),
                'active' => Subscription::where('status', 'active')->count(),
                'trialing' => Subscription::where('status', 'trialing')->count(),
                'past_due' => Subscription::where('status', 'past_due')->count(),
                'canceled' => Subscription::where('status', 'canceled')->count(),
            ],
            'organizations' => [
                'total' => Organization::count(),
                'active' => Organization::where('status', 'active')->count(),
                'suspended' => Organization::where('status', 'suspended')->count(),
                'by_plan' => Organization::select('plan', DB::raw('count(*) as count'))
                    ->groupBy('plan')
                    ->pluck('count', 'plan'),
            ],
            'payments' => [
                'total_count' => Payment::count(),
                'completed' => Payment::where('status', 'completed')->count(),
                'failed' => Payment::where('status', 'failed')->count(),
                'refunded' => Payment::where('status', 'refunded')->count(),
                'pending' => Payment::where('status', 'pending')->count(),
            ],
            'monthly_recurring_revenue' => $this->calculateMRR(),
        ];

        return response()->json([
            'success' => true,
            'data' => $metrics
        ]);
    }

    /**
     * List all subscriptions with filtering and pagination
     */
    public function listSubscriptions(Request $request)
    {
        $query = Subscription::with(['organization', 'plan'])
            ->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('plan_id')) {
            $query->where('plan_id', $request->plan_id);
        }

        if ($request->has('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('organization', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Date range filters
        if ($request->has('created_from')) {
            $query->where('created_at', '>=', $request->created_from);
        }

        if ($request->has('created_to')) {
            $query->where('created_at', '<=', $request->created_to);
        }

        $perPage = $request->input('per_page', 25);
        $subscriptions = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $subscriptions
        ]);
    }

    /**
     * Get subscription details
     */
    public function getSubscription(string $id)
    {
        $subscription = Subscription::with([
            'organization', 
            'plan',
            'organization.payments' => function ($q) {
                $q->orderBy('created_at', 'desc')->limit(10);
            }
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $subscription
        ]);
    }

    /**
     * Update subscription status
     */
    public function updateSubscription(Request $request, string $id)
    {
        $subscription = Subscription::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:active,trialing,past_due,canceled,unpaid',
            'current_period_end' => 'nullable|date',
            'cancellation_reason' => 'nullable|string|max:1000',
        ]);

        $oldStatus = $subscription->status;

        if ($request->has('status') && $request->status === 'canceled' && $oldStatus !== 'canceled') {
            $subscription->canceled_at = now();
        }

        if ($request->has('current_period_end')) {
            $subscription->current_period_end = $request->current_period_end;
        }

        $subscription->status = $request->status;
        $subscription->save();

        // Log the change (you may want to create an AuditLog model)
        $this->logAdminAction(
            'subscription_updated',
            "Subscription {$id} status changed from {$oldStatus} to {$request->status}",
            [
                'subscription_id' => $id,
                'old_status' => $oldStatus,
                'new_status' => $request->status,
                'reason' => $request->cancellation_reason ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Subscription updated successfully',
            'data' => $subscription->fresh()
        ]);
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription(Request $request, string $id)
    {
        $subscription = Subscription::findOrFail($id);

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
            'immediate' => 'boolean',
        ]);

        $immediate = $request->input('immediate', false);

        if ($immediate) {
            $subscription->status = 'canceled';
            $subscription->canceled_at = now();
            $subscription->current_period_end = now();
        } else {
            // Cancel at period end
            $subscription->status = 'canceled';
            $subscription->canceled_at = now();
        }

        $subscription->save();

        // Update organization plan if needed
        $organization = $subscription->organization;
        if ($organization && $immediate) {
            $freePlan = Plan::where('slug', 'free')->first();
            if ($freePlan) {
                $organization->plan = 'free';
                $organization->max_monitors = $freePlan->max_monitors;
                $organization->max_members = $freePlan->max_users;
                $organization->custom_branding = $freePlan->custom_branding;
                $organization->save();
            }
        }

        $this->logAdminAction(
            'subscription_canceled',
            "Subscription {$id} canceled by admin",
            [
                'subscription_id' => $id,
                'immediate' => $immediate,
                'reason' => $request->reason,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => $immediate 
                ? 'Subscription canceled immediately' 
                : 'Subscription will cancel at period end',
            'data' => $subscription->fresh()
        ]);
    }

    /**
     * List all payments with filtering and pagination
     */
    public function listPayments(Request $request)
    {
        $query = Payment::with(['organization', 'subscription'])
            ->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        if ($request->has('payment_provider')) {
            $query->where('payment_provider', $request->payment_provider);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('organization', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        // Date range filters
        if ($request->has('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('created_at', '<=', $request->date_to);
        }

        // Amount range filters
        if ($request->has('min_amount')) {
            $query->where('amount_cents', '>=', $request->min_amount * 100);
        }

        if ($request->has('max_amount')) {
            $query->where('amount_cents', '<=', $request->max_amount * 100);
        }

        $perPage = $request->input('per_page', 25);
        $payments = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    /**
     * Get payment details
     */
    public function getPayment(string $id)
    {
        $payment = Payment::with(['organization', 'subscription.plan'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $payment
        ]);
    }

    /**
     * Refund a payment
     */
    public function refundPayment(Request $request, string $id)
    {
        $payment = Payment::findOrFail($id);

        if ($payment->status !== 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Only completed payments can be refunded'
            ], 422);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
            'amount' => 'nullable|numeric|min:0.01',
        ]);

        $refundAmount = $request->input('amount', $payment->amount_cents / 100);

        // Update payment status
        $payment->status = 'refunded';
        $payment->save();

        // Create refund record (if you have a refunds table)
        // Refund::create([...]);

        $this->logAdminAction(
            'payment_refunded',
            "Payment {$id} refunded by admin",
            [
                'payment_id' => $id,
                'organization_id' => $payment->organization_id,
                'refund_amount_cents' => $refundAmount * 100,
                'reason' => $request->reason,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Payment refunded successfully',
            'data' => $payment->fresh()
        ]);
    }

    /**
     * List all plans
     */
    public function listPlans()
    {
        $plans = Plan::withCount(['subscriptions' => function ($q) {
            $q->whereIn('status', ['active', 'trialing']);
        }])->orderBy('price_cents')->get();

        return response()->json([
            'success' => true,
            'data' => $plans
        ]);
    }

    /**
     * Create new plan
     */
    public function createPlan(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:plans',
            'description' => 'nullable|string|max:1000',
            'price_cents' => 'required|integer|min:0',
            'interval' => 'required|in:monthly,yearly',
            'max_monitors' => 'required|integer|min:1',
            'max_users' => 'required|integer|min:1',
            'max_status_pages' => 'required|integer|min:0',
            'check_interval_minutes' => 'required|integer|min:1',
            'custom_branding' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $validated['id'] = (string) Str::uuid();

        $plan = Plan::create($validated);

        $this->logAdminAction(
            'plan_created',
            "New plan created: {$plan->name}",
            ['plan_id' => $plan->id, 'plan_data' => $validated]
        );

        return response()->json([
            'success' => true,
            'message' => 'Plan created successfully',
            'data' => $plan
        ], 201);
    }

    /**
     * Update plan
     */
    public function updatePlan(Request $request, string $id)
    {
        $plan = Plan::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price_cents' => 'sometimes|integer|min:0',
            'max_monitors' => 'sometimes|integer|min:1',
            'max_users' => 'sometimes|integer|min:1',
            'max_status_pages' => 'sometimes|integer|min:0',
            'check_interval_minutes' => 'sometimes|integer|min:1',
            'custom_branding' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $plan->update($validated);

        $this->logAdminAction(
            'plan_updated',
            "Plan updated: {$plan->name}",
            ['plan_id' => $plan->id, 'changes' => $validated]
        );

        return response()->json([
            'success' => true,
            'message' => 'Plan updated successfully',
            'data' => $plan->fresh()
        ]);
    }

    /**
     * Delete plan (soft delete - just deactivate)
     */
    public function deletePlan(string $id)
    {
        $plan = Plan::findOrFail($id);

        // Check if plan has active subscriptions
        $activeSubscriptions = Subscription::where('plan_id', $id)
            ->whereIn('status', ['active', 'trialing'])
            ->count();

        if ($activeSubscriptions > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete plan with active subscriptions. Deactivate instead.'
            ], 422);
        }

        $plan->is_active = false;
        $plan->save();

        $this->logAdminAction(
            'plan_deleted',
            "Plan deactivated: {$plan->name}",
            ['plan_id' => $id]
        );

        return response()->json([
            'success' => true,
            'message' => 'Plan deactivated successfully'
        ]);
    }

    /**
     * Get organization billing details
     */
    public function getOrganizationBilling(string $organizationId)
    {
        $organization = Organization::with([
            'subscriptions' => function ($q) {
                $q->orderBy('created_at', 'desc');
            },
            'subscriptions.plan',
            'payments' => function ($q) {
                $q->orderBy('created_at', 'desc')->limit(20);
            }
        ])->findOrFail($organizationId);

        $billingDetails = [
            'organization' => $organization,
            'current_subscription' => $organization->subscriptions->first(),
            'subscription_history' => $organization->subscriptions,
            'recent_payments' => $organization->payments,
            'stats' => [
                'total_paid' => Payment::where('organization_id', $organizationId)
                    ->where('status', 'completed')
                    ->sum('amount_cents') / 100,
                'total_payments' => Payment::where('organization_id', $organizationId)->count(),
                'failed_payments' => Payment::where('organization_id', $organizationId)
                    ->where('status', 'failed')
                    ->count(),
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $billingDetails
        ]);
    }

    /**
     * Grant complimentary/free subscription to organization
     */
    public function grantComplimentarySubscription(Request $request, string $organizationId)
    {
        $organization = Organization::findOrFail($organizationId);

        $validated = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'months' => 'required|integer|min:1|max:12',
            'reason' => 'required|string|max:1000',
        ]);

        $plan = Plan::findOrFail($request->plan_id);

        // Cancel existing active subscriptions
        Subscription::where('organization_id', $organizationId)
            ->whereIn('status', ['active', 'trialing'])
            ->update([
                'status' => 'canceled',
                'canceled_at' => now(),
            ]);

        // Create new complimentary subscription
        $subscription = Subscription::create([
            'id' => (string) Str::uuid(),
            'organization_id' => $organizationId,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonths($request->months),
        ]);

        // Update organization limits
        $organization->plan = $plan->slug;
        $organization->max_monitors = $plan->max_monitors;
        $organization->max_members = $plan->max_users;
        $organization->custom_branding = $plan->custom_branding;
        $organization->save();

        $this->logAdminAction(
            'complimentary_subscription_granted',
            "Complimentary {$plan->name} subscription granted to {$organization->name}",
            [
                'organization_id' => $organizationId,
                'plan_id' => $plan->id,
                'months' => $request->months,
                'reason' => $request->reason,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Complimentary {$plan->name} subscription granted for {$request->months} months",
            'data' => [
                'subscription' => $subscription->fresh(['plan']),
                'organization' => $organization->fresh(),
            ]
        ]);
    }

    /**
     * Suspend organization for non-payment
     */
    public function suspendOrganization(Request $request, string $organizationId)
    {
        $organization = Organization::findOrFail($organizationId);

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $organization->status = 'suspended';
        $organization->save();

        $this->logAdminAction(
            'organization_suspended',
            "Organization {$organization->name} suspended",
            [
                'organization_id' => $organizationId,
                'reason' => $request->reason,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Organization suspended successfully',
            'data' => $organization->fresh()
        ]);
    }

    /**
     * Reactivate organization
     */
    public function reactivateOrganization(Request $request, string $organizationId)
    {
        $organization = Organization::findOrFail($organizationId);

        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $organization->status = 'active';
        $organization->save();

        $this->logAdminAction(
            'organization_reactivated',
            "Organization {$organization->name} reactivated",
            [
                'organization_id' => $organizationId,
                'reason' => $request->reason ?? 'Manual reactivation',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Organization reactivated successfully',
            'data' => $organization->fresh()
        ]);
    }

    /**
     * Get revenue report
     */
    public function revenueReport(Request $request)
    {
        $validated = $request->validate([
            'period' => 'required|in:daily,weekly,monthly,yearly',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $dateFrom = $request->input('date_from', now()->subYear()->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));
        $period = $request->period;

        $format = match ($period) {
            'daily' => '%Y-%m-%d',
            'weekly' => '%Y-%u',
            'monthly' => '%Y-%m',
            'yearly' => '%Y',
        };

        $revenue = Payment::select(
            DB::raw("DATE_FORMAT(created_at, '{$format}') as period"),
            DB::raw('COUNT(*) as payment_count'),
            DB::raw('SUM(amount_cents) / 100 as revenue_usd'),
            DB::raw('COUNT(DISTINCT organization_id) as unique_customers')
        )
            ->where('status', 'completed')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        $summary = [
            'total_revenue' => $revenue->sum('revenue_usd'),
            'total_payments' => $revenue->sum('payment_count'),
            'average_revenue_per_period' => $revenue->avg('revenue_usd'),
            'periods' => $revenue,
        ];

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }

    /**
     * Get failed payments report
     */
    public function failedPaymentsReport(Request $request)
    {
        $validated = $request->validate([
            'days' => 'integer|min:1|max:365',
        ]);

        $days = $request->input('days', 30);

        $failedPayments = Payment::with('organization')
            ->where('status', 'failed')
            ->where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at', 'desc')
            ->paginate(25);

        $summary = [
            'total_failed' => Payment::where('status', 'failed')
                ->where('created_at', '>=', now()->subDays($days))
                ->count(),
            'total_amount' => Payment::where('status', 'failed')
                ->where('created_at', '>=', now()->subDays($days))
                ->sum('amount_cents') / 100,
            'by_organization' => Payment::select('organization_id', DB::raw('count(*) as count'))
                ->where('status', 'failed')
                ->where('created_at', '>=', now()->subDays($days))
                ->groupBy('organization_id')
                ->with('organization:id,name,email')
                ->get(),
            'failed_payments' => $failedPayments,
        ];

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }

    /**
     * Get audit log (placeholder - implement with actual audit log table)
     */
    public function auditLog(Request $request)
    {
        // This would query an audit_logs table
        // For now, return placeholder
        return response()->json([
            'success' => true,
            'data' => [
                'message' => 'Audit log feature - implement with audit_logs table',
                'logs' => []
            ]
        ]);
    }

    // Helper methods

    private function getRevenueForPeriod(?int $days): array
    {
        $query = Payment::where('status', 'completed');

        if ($days !== null) {
            $query->where('created_at', '>=', now()->subDays($days));
        }

        $amount = $query->sum('amount_cents') / 100;
        $count = $query->count();

        return [
            'amount_usd' => round($amount, 2),
            'payment_count' => $count,
        ];
    }

    private function calculateMRR(): array
    {
        // Calculate Monthly Recurring Revenue
        $mrr = Subscription::join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->whereIn('subscriptions.status', ['active', 'trialing'])
            ->where('plans.interval', 'monthly')
            ->sum('plans.price_cents') / 100;

        $arr = $mrr * 12;

        // Breakdown by plan
        $byPlan = Subscription::join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->whereIn('subscriptions.status', ['active', 'trialing'])
            ->where('plans.interval', 'monthly')
            ->select('plans.name', DB::raw('count(*) as subscriptions'), DB::raw('sum(plans.price_cents) / 100 as mrr'))
            ->groupBy('plans.name')
            ->get();

        return [
            'mrr_usd' => round($mrr, 2),
            'arr_usd' => round($arr, 2),
            'by_plan' => $byPlan,
        ];
    }

    private function logAdminAction(string $action, string $description, array $metadata = []): void
    {
        // Implement with your audit logging system
        // For example, create an AuditLog entry or log to file
        \Log::channel('admin')->info($description, [
            'action' => $action,
            'admin_user_id' => auth()->id(),
            'metadata' => $metadata,
        ]);
    }
}
