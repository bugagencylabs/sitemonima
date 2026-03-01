# Uptime Monitor - Admin Billing Service

A comprehensive admin backend service for managing billing as a system administrator for the Uptime Monitor application.

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Installation](#installation)
- [Database Setup](#database-setup)
- [Authentication](#authentication)
- [API Reference](#api-reference)
- [Admin User Guide](#admin-user-guide)
- [Database Schema](#database-schema)

---

## Overview

The Admin Billing Service provides system administrators with comprehensive tools to manage:

- Subscriptions and billing cycles
- Payments and refunds
- Subscription plans
- Organization billing status
- Revenue reporting and analytics
- Organization suspension/reactivation

---

## Features

### 📊 Dashboard & Analytics
- Real-time revenue metrics (daily, weekly, monthly, yearly, all-time)
- Monthly Recurring Revenue (MRR) and Annual Recurring Revenue (ARR)
- Subscription statistics by status
- Organization counts by plan
- Payment success/failure rates

### 🔄 Subscription Management
- View all subscriptions with filtering
- Update subscription status
- Cancel subscriptions (immediate or at period end)
- Grant complimentary subscriptions

### 💳 Payment Management
- View all payments with advanced filtering
- Process refunds (full or partial)
- Failed payments report with organization details
- Payment provider integration tracking

### 📋 Plan Management
- Create new subscription plans
- Update existing plans
- Activate/deactivate plans
- View plan subscription counts

### 🏢 Organization Management
- View organization billing details
- Suspend organizations for non-payment
- Reactivate suspended organizations
- Manage organization subscriptions

### 📈 Reporting
- Revenue reports (daily/weekly/monthly/yearly)
- Failed payments analysis
- Admin audit logging

---

## Installation

### 1. Copy Files

Ensure all the following files are in place:

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Admin/
│   │   │       └── AdminBillingController.php
│   │   └── Middleware/
│   │       └── SystemAdminMiddleware.php
├── database/
│   ├── admin/
│   │   ├── uptime_monitor_dump.sql
│   │   └── README.md
│   └── seeders/
│       └── SystemAdminSeeder.php
├── routes/
│   └── admin.php
└── app/Providers/
    └── RouteServiceProvider.php
```

### 2. Run Database Migration

Import the database dump:

```bash
# MySQL
mysql -u your_username -p your_database < database/admin/uptime_monitor_dump.sql

# Or using Laravel
php artisan db:seed --class=SystemAdminSeeder
```

### 3. Configure Middleware

The `RouteServiceProvider` has been updated to register the `system.admin` middleware alias.

### 4. Set Up Logging (Optional)

Add to `config/logging.php`:

```php
'channels' => [
    // ... existing channels
    'admin' => [
        'driver' => 'daily',
        'path' => storage_path('logs/admin.log'),
        'level' => 'info',
        'days' => 30,
    ],
],
```

---

## Database Setup

### Using the Database Dump

The database dump file (`uptime_monitor_dump.sql`) includes:

1. **Complete Schema**: All tables with proper indexes and foreign keys
2. **Seed Data**:
   - 5 users (including 2 system admins)
   - 4 subscription plans (Free, Starter, Pro, Enterprise)
   - 5 organizations (various states)
   - 7 sample payments
   - 6 sample monitors
   - Sample incidents, status pages, and more
3. **Helper Views**:
   - `v_organization_billing_summary` - Billing overview per organization
   - `v_monthly_revenue` - Monthly revenue report
   - `v_subscription_overview` - Subscription statistics
4. **Stored Procedures**:
   - `sp_get_organization_billing` - Get organization billing details
   - `sp_suspend_organization` - Suspend an organization
   - `sp_reactivate_organization` - Reactivate an organization
   - `sp_get_failed_payments` - Get failed payments report
   - `sp_grant_complimentary_subscription` - Grant free subscription

### Default Admin Credentials

| Email | Password | Role |
|-------|----------|------|
| `admin@sitemonitor.io` | `admin123` | System Admin (from dump) |
| `superadmin@sitemonitor.io` | `superadmin123` | Super Admin (from seeder) |
| `billing@sitemonitor.io` | `billing123` | Billing Admin (from seeder) |

### Seeder Users

Run the seeder for additional admin users:

```bash
php artisan db:seed --class=SystemAdminSeeder
```

---

## Authentication

### Getting an Access Token

1. Login as a system admin:

```bash
curl -X POST http://your-api-url/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "superadmin@sitemonitor.io",
    "password": "superadmin123"
  }'
```

2. Use the token in subsequent requests:

```bash
curl http://your-api-url/api/admin/billing/dashboard \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### System Admin Check

All admin routes require:
1. Valid authentication token
2. `is_system_admin = true` on the user record

---

## API Reference

### Base URL

```
/api/admin/billing
```

### Endpoints

#### Dashboard

```http
GET /api/admin/billing/dashboard
```

Returns billing metrics and statistics.

**Response:**
```json
{
  "success": true,
  "data": {
    "total_revenue": { ... },
    "subscriptions": { ... },
    "organizations": { ... },
    "monthly_recurring_revenue": { ... }
  }
}
```

---

#### Subscriptions

**List Subscriptions:**
```http
GET /api/admin/billing/subscriptions
```

Query Parameters:
- `status` - Filter by status (active, trialing, past_due, canceled, unpaid)
- `plan_id` - Filter by plan
- `organization_id` - Filter by organization
- `search` - Search organization name/email
- `created_from`, `created_to` - Date range
- `per_page` - Pagination size (default: 25)

**Get Subscription:**
```http
GET /api/admin/billing/subscriptions/{id}
```

**Update Subscription:**
```http
PUT /api/admin/billing/subscriptions/{id}
```

Body:
```json
{
  "status": "canceled",
  "current_period_end": "2026-12-31T23:59:59Z",
  "cancellation_reason": "Customer requested cancellation"
}
```

**Cancel Subscription:**
```http
POST /api/admin/billing/subscriptions/{id}/cancel
```

Body:
```json
{
  "reason": "Non-payment",
  "immediate": true
}
```

---

#### Payments

**List Payments:**
```http
GET /api/admin/billing/payments
```

Query Parameters:
- `status` - pending, completed, failed, refunded
- `organization_id` - Filter by organization
- `payment_provider` - Filter by provider (stripe, paypal, etc.)
- `search` - Search organization name
- `date_from`, `date_to` - Date range
- `min_amount`, `max_amount` - Amount range
- `per_page` - Pagination size

**Get Payment:**
```http
GET /api/admin/billing/payments/{id}
```

**Refund Payment:**
```http
POST /api/admin/billing/payments/{id}/refund
```

Body:
```json
{
  "reason": "Customer complaint",
  "amount": 29.00
}
```

**Failed Payments Report:**
```http
GET /api/admin/billing/payments/failed/report?days=30
```

---

#### Plans

**List Plans:**
```http
GET /api/admin/billing/plans
```

**Create Plan:**
```http
POST /api/admin/billing/plans
```

Body:
```json
{
  "name": "Business",
  "slug": "business",
  "description": "For medium businesses",
  "price_cents": 4900,
  "interval": "monthly",
  "max_monitors": 25,
  "max_users": 10,
  "max_status_pages": 3,
  "check_interval_minutes": 1,
  "custom_branding": true,
  "is_active": true
}
```

**Update Plan:**
```http
PUT /api/admin/billing/plans/{id}
```

**Delete Plan:**
```http
DELETE /api/admin/billing/plans/{id}
```

---

#### Organization Billing

**Get Organization Billing:**
```http
GET /api/admin/billing/organizations/{organizationId}
```

**Grant Complimentary Subscription:**
```http
POST /api/admin/billing/organizations/{organizationId}/grant-subscription
```

Body:
```json
{
  "plan_id": "uuid-of-pro-plan",
  "months": 3,
  "reason": "Goodwill gesture for service outage"
}
```

**Suspend Organization:**
```http
POST /api/admin/billing/organizations/{organizationId}/suspend
```

Body:
```json
{
  "reason": "Repeated failed payments"
}
```

**Reactivate Organization:**
```http
POST /api/admin/billing/organizations/{organizationId}/reactivate
```

Body:
```json
{
  "reason": "Payment received"
}
```

---

#### Reports

**Revenue Report:**
```http
GET /api/admin/billing/reports/revenue?period=monthly&date_from=2026-01-01&date_to=2026-12-31
```

Period options: `daily`, `weekly`, `monthly`, `yearly`

---

## Admin User Guide

### Common Workflows

#### 1. Processing a Refund

1. Find the payment:
   ```http
   GET /api/admin/billing/payments?search=customer@example.com
   ```

2. Process refund:
   ```http
   POST /api/admin/billing/payments/{payment_id}/refund
   {"reason": "Customer request", "amount": 29.00}
   ```

#### 2. Handling Failed Payments

1. Get failed payments report:
   ```http
   GET /api/admin/billing/payments/failed/report?days=7
   ```

2. Suspend organization if necessary:
   ```http
   POST /api/admin/billing/organizations/{org_id}/suspend
   {"reason": "Multiple failed payments"}
   ```

#### 3. Granting Complimentary Access

1. Find the organization
2. Grant subscription:
   ```http
   POST /api/admin/billing/organizations/{org_id}/grant-subscription
   {
     "plan_id": "uuid-of-plan",
     "months": 6,
     "reason": "Enterprise partnership agreement"
   }
   ```

#### 4. Creating a New Plan

```http
POST /api/admin/billing/plans
{
  "name": "Starter Plus",
  "slug": "starter-plus",
  "description": "Enhanced starter plan",
  "price_cents": 1500,
  "interval": "monthly",
  "max_monitors": 15,
  "max_users": 8,
  "max_status_pages": 2,
  "check_interval_minutes": 1,
  "custom_branding": false,
  "is_active": true
}
```

---

## Database Schema

### Core Billing Tables

#### plans
| Column | Type | Description |
|--------|------|-------------|
| id | UUID | Primary key |
| name | VARCHAR | Plan name |
| slug | VARCHAR | Unique identifier |
| description | TEXT | Plan description |
| price_cents | INT | Price in cents |
| interval | VARCHAR | monthly/yearly |
| max_monitors | INT | Monitor limit |
| max_users | INT | User limit |
| max_status_pages | INT | Status page limit |
| check_interval_minutes | INT | Check frequency |
| custom_branding | BOOLEAN | Custom branding feature |
| is_active | BOOLEAN | Plan availability |

#### subscriptions
| Column | Type | Description |
|--------|------|-------------|
| id | UUID | Primary key |
| organization_id | UUID | FK to organizations |
| plan_id | UUID | FK to plans |
| status | VARCHAR | Subscription status |
| current_period_start | TIMESTAMP | Billing period start |
| current_period_end | TIMESTAMP | Billing period end |
| canceled_at | TIMESTAMP | Cancellation date |
| trial_ends_at | TIMESTAMP | Trial expiration |

#### payments
| Column | Type | Description |
|--------|------|-------------|
| id | UUID | Primary key |
| organization_id | UUID | FK to organizations |
| subscription_id | UUID | FK to subscriptions |
| amount_cents | INT | Payment amount |
| currency | VARCHAR | Currency code |
| status | VARCHAR | Payment status |
| payment_provider | VARCHAR | Stripe, PayPal, etc. |
| failure_reason | TEXT | If failed |

---

## Security Considerations

1. **Access Control**: Only users with `is_system_admin = true` can access admin endpoints
2. **Audit Logging**: All admin actions are logged to `storage/logs/admin.log`
3. **Rate Limiting**: Consider adding rate limiting to admin endpoints
4. **IP Whitelisting**: For production, consider restricting admin access by IP

---

## Troubleshooting

### Common Issues

**"System administrator access required" error:**
- Ensure the user has `is_system_admin = true` in the database
- Verify the token is valid and not expired

**Routes not working:**
- Check that `RouteServiceProvider` is updated with the middleware alias
- Clear route cache: `php artisan route:clear`

**Database errors:**
- Ensure all migrations have been run
- Check that foreign keys reference existing records

---

## Support

For issues or questions regarding the Admin Billing Service:

1. Check the logs in `storage/logs/admin.log`
2. Review the audit trail in the admin endpoints
3. Contact the development team

---

*Last Updated: 2026-02-23*
