# KAR Labs POS

KAR Labs POS is a Laravel 12 and Vue 3 point-of-sale monolith customized for KAR Labs. It provides sales, orders, product and inventory management, customers, users, roles, settings, and reporting in one runnable project.

## Technology

- Laravel 12 / PHP 8.2+
- Vue 3 + TypeScript
- Tailwind CSS 4
- Vite 7
- MariaDB / MySQL compatible database

## Local development

```bash
composer install
npm install
php artisan migrate
npm run build
php artisan serve
```

For development with Vite, run `npm run dev` in a separate terminal. Copy `.env.example` to `.env`, generate the application key, and configure the database before running migrations. Never commit `.env`, credentials, `vendor`, or `node_modules`.

## Product identity

User-facing branding is **KAR Labs POS**. The application is built on the NexoPOS core, currently version 6.2.1. Internal namespaces, package identifiers, permissions, migrations, option keys, module identifiers, and marketplace integrations remain unchanged for compatibility.

## Repository

Primary repository: `https://github.com/fikardzf/karlabs-pos`  
Primary branch: `main`

## License and upstream compatibility

See `LICENSE` for the applicable open-source license. Core technical identifiers are intentionally retained to support updates and extension compatibility.
