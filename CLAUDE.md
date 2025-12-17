# Calendar App - Backend

This file provides comprehensive guidance to Claude Code when working with the Calendar App backend.

## Project Overview

The Calendar App backend is a Laravel 11+ REST API with multi-tenant architecture using Stancl/Tenancy. It provides authentication, role-based permissions, and calendar management capabilities.

## Architecture

### System Components

-   **Backend**: Laravel 11+ REST API with single database multi-tenancy
-   **Authentication**: Laravel Passport OAuth2 with personal access tokens
-   **Permissions**: Spatie Laravel Permission with role-based access control
-   **Database**: PostgreSQL with tenant-isolated data
-   **Queue**: Database-based queue system

### Key Features

1. **Multi-tenancy**: Single database with tenant isolation via tenant_id
2. **Authentication**: JWT-based authentication with Passport
3. **Role Management**: Owner, Admin, Member roles with granular permissions
4. **Calendar Events**: CRUD operations for calendar events (to be implemented)
5. **Team Management**: User invitations and role assignments

## Development Setup

### Prerequisites

-   PHP 8.2+ with Laravel requirements
-   Node.js 20+ and npm (for assets compilation)
-   PostgreSQL 14+
-   Composer for PHP dependencies

### Quick Start

```bash
# Backend Setup
cd calendar-back
composer install
cp .env.example .env
# Configure database settings in .env
php artisan key:generate
php artisan passport:keys
php artisan migrate
php artisan db:seed
php artisan serve
```

## Development Commands

### Backend Commands

```bash
# Development
php artisan serve                    # Start development server
php artisan queue:work              # Process queued jobs
php artisan pail                    # Real-time log viewer

# Database
php artisan migrate                  # Run migrations
php artisan migrate:fresh --seed    # Fresh migration with seed data
php artisan db:seed                 # Seed data

# Testing
vendor/bin/pest                     # Run tests (when implemented)
vendor/bin/pint                     # Fix code style (when implemented)
```

## Project Structure

```
calendar-back/
├── app/
│   ├── Enums/                      # System enums
│   │   ├── SystemRole.php          # User roles
│   │   └── SystemPermission.php    # System permissions
│   ├── Http/
│   │   ├── Controllers/Api/        # API endpoints
│   │   │   └── AuthController.php  # Authentication
│   │   ├── Requests/               # Request validation
│   │   │   ├── LoginRequest.php
│   │   │   └── RegisterRequest.php
│   │   ├── Resources/              # API responses
│   │   │   ├── UserResource.php
│   │   │   └── TenantResource.php
│   │   └── Middleware/
│   │       └── InitializeTenancyByRequestData.php
│   ├── Models/                     # Eloquent models
│   │   ├── Tenant.php             # Tenant model
│   │   └── User.php               # User model
│   ├── Services/                   # Business logic
│   │   └── AuthService.php        # Authentication logic
│   └── Traits/                     # Shared functionality
│       ├── BelongsToTenant.php    # Tenant scoping
│       └── HasUlids.php           # ULID primary keys
├── database/
│   ├── migrations/                 # Schema definitions
│   └── seeders/
│       └── RolesAndPermissionsSeeder.php
└── routes/
    ├── api.php                     # Public API routes
    └── tenant.php                  # Tenant-specific routes (future)
```

## API Architecture

### Authentication

-   **Method**: Laravel Passport OAuth2 with personal access tokens
-   **Token Type**: Bearer JWT
-   **Headers**:
    -   `Authorization: Bearer {token}`
    -   `X-Tenant-ID: {tenant_id}` (for tenant context)
    -   `Content-Type: application/json`
    -   `Accept: application/json`

### API Endpoints

#### Authentication

```bash
# Public Authentication Routes
POST /api/auth/register    # User registration with tenant creation
POST /api/auth/login       # User authentication
POST /api/auth/logout      # Token revocation
GET  /api/auth/me         # Get current user info
```

#### Response Format

```json
{
    "data": {
        // Resource data
    },
    "message": "Success message",
    "status": "success"
}
```

## Database Schema

### Multi-tenancy Tables

```sql
-- Tenants
tenants: id (ULID), company_name, timezone, is_profile_completed, data, created_at, updated_at, deleted_at

-- Users
users: id (ULID), tenant_id, name, email, phone, status, email_verified_at, password, remember_token, created_at, updated_at, deleted_at

-- Tenant-User Relationships
tenant_user: id, tenant_id, user_id, status, created_at, updated_at
```

### Authentication & Permissions

```sql
-- OAuth (Laravel Passport)
oauth_clients, oauth_personal_access_clients, oauth_access_tokens, oauth_refresh_tokens

-- Permissions (Spatie Laravel Permission)
permissions, roles, model_has_permissions, model_has_roles, role_has_permissions
```

## Role & Permission System

### System Roles

-   **Owner**: Full access to all tenant resources and settings
-   **Admin**: Manage calendar events, team members, view settings
-   **Member**: View calendar events and team members

### System Permissions

-   **Calendar Events**: `MANAGE_CALENDAR_EVENTS`, `VIEW_CALENDAR_EVENTS`
-   **Team Management**: `MANAGE_TEAM_MEMBERS`, `VIEW_TEAM_MEMBERS`
-   **Account Settings**: `MANAGE_ACCOUNT_SETTINGS`, `VIEW_ACCOUNT_SETTINGS`
-   **Integrations**: `MANAGE_INTEGRATIONS`, `VIEW_INTEGRATIONS`

## Multi-tenancy Implementation

### Tenant Identification

-   Uses `X-Tenant-ID` header for API requests
-   Automatic tenant context switching via middleware
-   Single database with tenant_id columns for isolation

### Tenant Scoping

```php
// Models automatically scoped by tenant
use App\Traits\BelongsToTenant;

class Event extends Model
{
    use BelongsToTenant;
    // Automatically filtered by current tenant
}
```

## Security Considerations

1. **Multi-tenant Isolation**: Automatic tenant scoping prevents data leakage
2. **Authentication**: JWT tokens with expiration
3. **Authorization**: Role-based permissions with Spatie Laravel Permission
4. **Validation**: Request validation for all inputs
5. **ULID Primary Keys**: Non-sequential, secure identifiers

## Development Conventions

### Controllers

-   **AVOID using services** - implement logic directly in controllers for simple operations
-   **NEVER use try-catch blocks** - let Laravel handle exceptions naturally
-   **ALWAYS return API resources** when possible, never raw models
-   Use `data_get()` function to extract request parameters after validation
-   Use database transactions for multi-step operations
-   Use form request classes for validation
-   Handle errors gracefully with proper HTTP status codes

### Request Parameter Handling

```php
// ALWAYS validate first, then extract with data_get()
public function store(StoreRequest $request)
{
    $input = $request->validated();

    $name = data_get($input, 'name');
    $email = data_get($input, 'email');
    $status = data_get($input, 'status', 'active'); // with default

    // Never access $request->name directly
}
```

### Response Structure

```php
// ALWAYS return resources, never raw models
return ModelResource::make(model)->additional([
    'meta'=> 'additional_data'
]);
```

### Always handle validation rule as arrays

### Models

-   Use ULID for primary keys via Laravel's built-in `HasUlids` trait
-   Implement `BelongsToTenant` for tenant-scoped models
-   Use soft deletes where appropriate
-   Define relationships and scopes clearly
-   **NEVER use `$fillable` property** - always use `protected $guarded = []` instead

### Jobs

-   **Keep jobs minimal** - only pass mandatory parameters (IDs, not models)
-   Fetch models inside the job's handle method
-   Always check if models exist before processing
-   Use string/integer IDs instead of serializing entire models

### Services (When Needed)

-   Only create services for complex business logic
-   Use database transactions for multi-step operations
-   Avoid services for simple CRUD operations

### API Resources

-   Transform model data consistently
-   Hide sensitive information
-   Include related data when necessary
-   Provide computed properties for frontend consumption

## Environment Variables

```bash
# Application
APP_NAME="Calendar App"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=calendar_app
DB_USERNAME=postgres
DB_PASSWORD=postgres

# Queue
QUEUE_CONNECTION=database

# Session/Cache
SESSION_DRIVER=database
CACHE_STORE=database
```

## Common Development Tasks

### Adding a New API Endpoint

1. Create controller method in appropriate controller
2. Add route in `routes/api.php` or `routes/tenant.php`
3. Create form request class for validation
4. Create or update API resource
5. Implement service method if needed

### Adding a New Model

1. Create migration with proper tenant_id column
2. Create model with appropriate traits (`HasUlids`, `BelongsToTenant`)
3. Define relationships and scopes
4. Add to API resource if needed

### Adding a New Permission

1. Add to `app/Enums/SystemPermission.php`
2. Update `RolesAndPermissionsSeeder.php`
3. Run seeder to create permission
4. Use in controllers via middleware or direct checks

## Troubleshooting

### Common Issues

1. **Tenant not found**: Check `X-Tenant-ID` header is set correctly
2. **Permission denied**: Verify user role and permissions
3. **Migration issues**: Ensure database connection is working
4. **Token issues**: Check Passport keys are generated

### Debug Tools

-   Laravel Pail for real-time logs
-   Artisan Tinker for quick testing
-   Database query logging in development

This implementation provides a solid foundation for a multi-tenant calendar application with proper authentication, authorization, and tenant isolation.
