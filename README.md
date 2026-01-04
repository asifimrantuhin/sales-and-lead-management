# Sales & Lead Management CRM

A comprehensive CRM system built with Laravel + Vue.js + MySQL for managing sales leads through their entire lifecycle, with role-based dashboards, sales funnel analytics, and automated reminder systems.

## 🎯 Features

### Authentication & Authorization
- **Super Admin**: Full system access
- **Sales Manager**: Team management + reports
- **Sales Representative**: Own leads + limited access
- **Viewer**: Read-only access

### Lead Management
- Complete lead lifecycle: New → Contacted → Qualified → Proposal → Negotiation → Closed-Won/Closed-Lost
- Auto-assignment based on round-robin
- Lead scoring and probability tracking
- Activity logging
- Reminder system

### Sales Analytics
- Funnel conversion rates
- Lead source performance
- Team performance metrics
- Time-based analytics
- Forecast vs actual

### Advanced Features
- Redis caching implementation
- Cron jobs for reminders
- Real-time notifications
- Excel export functionality

## 📋 Requirements

- PHP 8.2+
- Composer
- Node.js 18+
- MySQL 8.0+
- Redis (optional, for caching)

## 🚀 Installation

### Backend Setup

1. Navigate to the backend directory:
```bash
cd backend
```

2. Install PHP dependencies:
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

5. Configure your `.env` file with database credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crm_database
DB_USERNAME=your_username
DB_PASSWORD=your_password

CACHE_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

6. Run migrations:
```bash
php artisan migrate
```

7. Seed the database:
```bash
php artisan db:seed
```

8. Install Sanctum:
```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate
```

### Frontend Setup

1. Navigate to the frontend directory:
```bash
cd frontend
```

2. Install dependencies:
```bash
npm install
```

3. Start development server:
```bash
npm run dev
```

### Running the Application

1. Start Laravel backend (in backend directory):
```bash
php artisan serve
```

2. Start Vue.js frontend (in frontend directory):
```bash
npm run dev
```

3. Access the application:
- Frontend: http://localhost:3000
- Backend API: http://localhost:8000

## 🔐 Default Login Credentials

After seeding, you can login with:

- **Super Admin**: admin@crm.com / password
- **Sales Manager**: manager@crm.com / password
- **Sales Rep**: john@crm.com / password
- **Sales Rep**: jane@crm.com / password
- **Viewer**: viewer@crm.com / password

## 📁 Project Structure

```
Sales & Lead Management/
├── backend/                 # Laravel API
│   ├── app/
│   │   ├── Console/        # Artisan commands
│   │   ├── Http/
│   │   │   ├── Controllers/API/
│   │   │   ├── Requests/   # Form validation
│   │   │   └── Resources/  # API resources
│   │   ├── Models/
│   │   ├── Notifications/
│   │   └── Services/       # Business logic
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   └── routes/
│       └── api.php
└── frontend/                # Vue.js SPA
    ├── src/
    │   ├── components/
    │   ├── layouts/
    │   ├── router/
    │   ├── services/
    │   ├── stores/         # Pinia stores
    │   └── views/
    └── package.json
```

## 🔄 Cron Jobs

Add to your crontab for scheduled tasks:

```bash
* * * * * cd /path-to-project/backend && php artisan schedule:run >> /dev/null 2>&1
```

This will run:
- Reminder notifications (hourly)
- Activity log cleanup (monthly)

## 📊 API Endpoints

### Authentication
- `POST /api/login` - Login
- `POST /api/logout` - Logout
- `GET /api/me` - Get current user

### Leads
- `GET /api/leads` - List leads
- `POST /api/leads` - Create lead
- `GET /api/leads/{id}` - Get lead
- `PUT /api/leads/{id}` - Update lead
- `DELETE /api/leads/{id}` - Delete lead
- `GET /api/leads/stats/summary` - Get lead statistics

### Activities
- `GET /api/leads/{leadId}/activities` - Get lead activities
- `POST /api/leads/{leadId}/activities` - Add activity

### Reminders
- `GET /api/reminders` - List reminders
- `POST /api/reminders` - Create reminder
- `PUT /api/reminders/{id}` - Update reminder
- `DELETE /api/reminders/{id}` - Delete reminder

### Analytics
- `GET /api/analytics/funnel` - Funnel metrics
- `GET /api/analytics/source-performance` - Source performance
- `GET /api/analytics/team-performance` - Team performance
- `GET /api/analytics/time-based` - Time-based analytics

### Dashboards
- `GET /api/dashboard/sales-rep` - Sales rep dashboard
- `GET /api/dashboard/sales-manager` - Manager dashboard
- `GET /api/dashboard/admin` - Admin dashboard

### Export
- `GET /api/export/leads` - Export leads to Excel

## 🛠️ Code Standards

- **Laravel Resources** for API responses
- **Form Request** validation
- **Service classes** for complex business logic
- **Vue.js Composition API**
- **Proper error handling**

## 📝 License

MIT License

## 👥 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

