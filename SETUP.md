# Quick Setup Guide

## Prerequisites
- PHP 8.2+
- Composer
- Node.js 18+
- MySQL 8.0+
- Redis (optional)

## Step-by-Step Setup

### 1. Backend Setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` file:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crm_database
DB_USERNAME=root
DB_PASSWORD=

CACHE_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

```bash
php artisan migrate
php artisan db:seed
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate
```

### 2. Frontend Setup

```bash
cd frontend
npm install
```

### 3. Run Application

**Terminal 1 (Backend):**
```bash
cd backend
php artisan serve
```

**Terminal 2 (Frontend):**
```bash
cd frontend
npm run dev
```

### 4. Access Application

- Frontend: http://localhost:3000
- Backend API: http://localhost:8000

### 5. Login Credentials

- Super Admin: admin@crm.com / password
- Sales Manager: manager@crm.com / password
- Sales Rep: john@crm.com / password
- Viewer: viewer@crm.com / password

## Cron Job Setup

Add to crontab:
```bash
* * * * * cd /path-to-project/backend && php artisan schedule:run >> /dev/null 2>&1
```

## Troubleshooting

1. **CORS Issues**: Make sure Sanctum middleware is configured in `bootstrap/app.php`
2. **Redis Connection**: If Redis is not available, change `CACHE_DRIVER=file` in `.env`
3. **Database Connection**: Verify MySQL credentials in `.env`
4. **Port Conflicts**: Change ports in `vite.config.js` and `php artisan serve --port=8001`

