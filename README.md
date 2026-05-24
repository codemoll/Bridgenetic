# ⚡ Gateway - Virtual Account Collection Infrastructure

A production-grade fintech SaaS platform for virtual account collection. Enables merchants to create dedicated virtual bank accounts for customers, receive deposit notifications via webhooks, and manage collected funds.

## Architecture

```
Merchant App → Gateway API → Flutterwave → Virtual Bank Account
                    ↓
            Webhook Notification → Merchant Webhook URL
```

## Tech Stack

- **Backend:** Laravel 12, PHP 8.3+
- **Frontend:** Blade Templates, Tailwind CSS, Alpine.js
- **Database:** MySQL
- **Queue:** Redis
- **Auth:** Laravel Sanctum
- **Server:** NGINX + Ubuntu

## Features

### Merchant Features
- Register/Login with email verification
- Generate/regenerate API keys
- Create customers & virtual accounts
- Receive deposit webhooks
- View transactions, wallet balance
- Request withdrawals
- API documentation built-in

### Admin Features
- Merchant management (activate/suspend/freeze)
- KYC approval/rejection
- Withdrawal approval/rejection
- Transaction monitoring
- Revenue dashboard
- Audit logs

### Security
- HMAC webhook signature verification
- API key + secret key authentication
- Rate limiting
- Idempotent transaction processing
- Atomic wallet operations with DB locking
- CSRF protection
- Input validation & XSS protection

## Installation

### Prerequisites
- PHP 8.3+
- Composer
- MySQL 8.0+
- Redis
- Node.js (for Tailwind compilation, optional with CDN)

### Setup

```bash
# Clone the repository
cd Gateway

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure database in .env
# DB_DATABASE=gateway_platform
# DB_USERNAME=root
# DB_PASSWORD=your_password

# Configure Redis in .env
# REDIS_HOST=127.0.0.1

# Configure Flutterwave credentials in .env
# FLUTTERWAVE_BASE_URL=https://api.flutterwave.com
# FLUTTERWAVE_SECRET_KEY=your_secret_key
# FLUTTERWAVE_PUBLIC_KEY=your_public_key
# FLUTTERWAVE_WEBHOOK_SECRET_HASH=your_webhook_secret_hash

# Run migrations
php artisan migrate

# Seed database (creates admin + sample data)
php artisan db:seed

# Start the application
php artisan serve
```

### Queue Worker

```bash
php artisan queue:work redis --queue=default --tries=3
```

### Scheduler

```bash
# Add to crontab
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

## Default Credentials

### Admin Panel
- URL: `/admin/login`
- Email: `admin@gateway.com`
- Password: `password`

### Demo Merchant
- URL: `/login`
- Email: `demo@business.com`
- Password: `password123`

## API Documentation

### Base URL
```
{APP_URL}/api/v1
```

### Authentication
```
Authorization: Bearer {sanctum_token}
// or
X-Api-Key: {api_key}
```

### Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | /auth/register | Register merchant |
| POST | /auth/login | Login |
| POST | /auth/logout | Logout |
| GET | /merchant/profile | Get profile |
| PUT | /merchant/profile | Update profile |
| POST | /merchant/webhook | Set webhook URL |
| POST | /api-keys/generate | Generate API keys |
| POST | /customers/create | Create customer |
| GET | /customers | List customers |
| POST | /virtual-accounts/create | Create virtual account |
| GET | /virtual-accounts | List accounts |
| GET | /transactions | List transactions |
| GET | /transactions/{ref} | Get transaction |
| POST | /withdrawals/create | Request withdrawal |
| GET | /withdrawals | List withdrawals |

### Webhook Events
- `deposit.success` - Deposit received
- `withdrawal.success` - Withdrawal processed
- `withdrawal.failed` - Withdrawal failed/rejected

### Response Format
```json
{
    "status": true,
    "message": "Success",
    "data": {}
}
```

## Project Structure

```
app/
├── Events/          # Domain events
├── Exceptions/      # Exception handling
├── Http/
│   ├── Controllers/
│   │   ├── Admin/       # Admin panel controllers
│   │   ├── Api/V1/      # API v1 controllers
│   │   └── Merchant/    # Merchant web controllers
│   ├── Middleware/      # Custom middleware
│   └── Requests/       # Form requests
├── Jobs/            # Queue jobs
├── Listeners/       # Event listeners
├── Models/          # Eloquent models
├── Providers/       # Service providers
├── Services/        # Business logic services
└── Traits/          # Reusable traits

config/
├── app.php
├── auth.php
├── database.php
├── flutterwave.php  # Flutterwave API config
├── platform.php     # Platform fees & limits
├── queue.php
└── sanctum.php

database/
├── migrations/      # All table migrations
└── seeders/         # Database seeders

resources/views/
├── admin/           # Admin panel views
├── auth/            # Authentication views
├── layouts/         # Layout templates
└── merchant/        # Merchant dashboard views

routes/
├── api.php          # API routes
├── console.php      # Console commands
└── web.php          # Web routes
```

## NGINX Configuration

See `nginx.conf` for production NGINX setup.

## Deployment

```bash
# Production optimization
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force

# Supervisor for queue workers
[program:gateway-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/gateway/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/gateway/storage/logs/worker.log
```

## License

Proprietary - All rights reserved.
