# WMS Capacity Backend (Laravel 10 + MySQL)

This folder contains Laravel 10 backend business code (models/controllers/routes/migrations/seeders) for the capacity management system.
It is designed to be overlaid on top of a standard Laravel 10 project.

## Tech Stack

- Laravel 10
- MySQL 8
- REST API (JSON)

## Quick Start

1. Create a fresh Laravel 10 project first:

```bash
composer create-project laravel/laravel backend-app "10.*"
```

2. Copy this folder's business files into that project (merge directories):

- `app/Models/*`
- `app/Http/Controllers/Api/*`
- `routes/api.php`
- `database/migrations/*`
- `database/seeders/*`
- `.env.example` (optional reference)

3. In `backend-app`, install dependencies:

```bash
composer install
```

4. Create environment file:

```bash
cp .env.example .env
```

5. Configure database in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wms_capacity
DB_USERNAME=root
DB_PASSWORD=your_password
```

6. Generate app key:

```bash
php artisan key:generate
```

7. Run migrations and seeders:

```bash
php artisan migrate --seed
```

8. Start server:

```bash
php artisan serve
```

Default API base URL:

`http://127.0.0.1:8000/api`

## API Endpoints

- `GET /api/warehouses`
- `GET /api/capacity-records?warehouse_code=wuhan`
- `GET /api/wms-overviews` or `GET /api/wms-overviews?warehouse_code=wuhan`
- `GET /api/sync-configs`
- `POST /api/sync-configs/feishu`
- `PUT /api/sync-configs/feishu/{id}`
- `DELETE /api/sync-configs/feishu/{id}`
- `POST /api/sync-configs/feishu/{id}/activate`
- `POST /api/sync-configs/wms`
- `PUT /api/sync-configs/wms/{id}`
- `DELETE /api/sync-configs/wms/{id}`
- `POST /api/sync-configs/wms/{id}/activate`
- `POST /api/sync/feishu` (optionally with `warehouse_code`)
- `POST /api/sync/wms`

## Notes

- The `sync/*` APIs are implemented as service-side synchronization placeholders.
- `sync/feishu` supports `feishu_config_id`, and `sync/wms` supports `wms_config_id`.
- Frontend can switch active Feishu/WMS config and manually choose sync target.
- You can replace `SyncController` internals with real Feishu/WMS adapters later.
