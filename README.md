# SiteMonitor - Uptime Monitoring System

A comprehensive uptime monitoring and status page management system built with Laravel.

## Features

### Monitor Types
- **HTTP/HTTPS Monitoring** - Check website availability and response times
- **SSL Certificate Monitoring** - Track certificate expiration dates
- **Domain Expiration Monitoring** - Monitor domain registration expiry
- **Keyword Monitoring** - Verify specific content exists on pages
- **JSON Schema Validation** - Validate API responses against schemas
- **Heartbeat Monitoring** - Track periodic job execution
- **DNS Monitoring** - Verify DNS record configurations
- **TCP Port Monitoring** - Check service availability on specific ports
- **Ping Monitoring** - ICMP ping checks for server availability

### Notification Channels
- Email (SMTP)
- Slack
- Discord
- Microsoft Teams
- Telegram
- PagerDuty
- Webhooks (Generic)
- SMS (via Twilio)
- Pushover

### Additional Features
- **Status Pages** - Public-facing status pages with custom branding
- **Maintenance Windows** - Schedule and manage maintenance periods
- **Response Time Alerts** - Get notified when response times exceed thresholds
- **Multi-tenant** - Organization-based access control
- **Admin Dashboard** - System administration and billing management
- **API Access** - Full REST API for integrations

## Requirements

- PHP 8.4+
- PostgreSQL 15+
- Redis 7+
- Composer

## Installation

1. Clone the repository:
```bash
git clone <repository-url>
cd sitemonima
```

2. Install dependencies:
```bash
composer install
```

3. Copy environment file:
```bash
cp .env.example .env
```

4. Generate application key:
```bash
php artisan key:generate
```

5. Configure your database in `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=sitemonitor
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

6. Configure Redis in `.env`:
```env
REDIS_HOST=localhost
REDIS_PORT=6379
```

7. Run migrations:
```bash
php artisan migrate
```

8. Seed admin users:
```bash
php artisan db:seed --class=SystemAdminSeeder
```

9. Start the queue worker:
```bash
php artisan horizon
```

10. Start the scheduler:
```bash
php artisan schedule:work
```

## Docker Deployment

The project includes Docker configuration for easy deployment:

```bash
docker-compose up -d
```

This will start:
- PHP-FPM application server
- Nginx web server
- PostgreSQL database
- Redis cache/queue
- Laravel Horizon (queue worker)
- Laravel Scheduler (cron)

## Default Admin Credentials

After seeding, the following admin users are created:

- **Super Admin**: superadmin@sitemonitor.io / superadmin123
- **Billing Admin**: billing@sitemonitor.io / billing123
- **Support Admin**: support@sitemonitor.io / support123

## API Documentation

The API is available at `/api` with the following endpoints:

### Authentication
- `POST /api/auth/login` - User login
- `POST /api/auth/register` - User registration
- `POST /api/auth/logout` - User logout

### Monitors
- `GET /api/monitors` - List all monitors
- `POST /api/monitors` - Create a new monitor
- `GET /api/monitors/{id}` - Get monitor details
- `PUT /api/monitors/{id}` - Update monitor
- `DELETE /api/monitors/{id}` - Delete monitor

### Status Pages
- `GET /api/status-pages` - List status pages
- `POST /api/status-pages` - Create status page
- `GET /api/status-pages/{id}` - Get status page

## Architecture

This project follows Domain-Driven Design (DDD) principles with a Clean Architecture approach:

```
src/
├── Billing/           # Billing and subscription management
├── Monitoring/        # Monitor and check domain
├── Organization/      # Organization and member management
├── Shared/           # Shared domain components
└── User/             # User domain
```

## Testing

Run the test suite:

```bash
php artisan test
```

## License

This project is proprietary software.

## Support

For support, please contact the system administrators.
