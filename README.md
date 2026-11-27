# Firdous Parfums

Firdous Parfums is a Laravel and Vue storefront for a multilingual perfume catalog and online ordering. The application includes product discovery, fragrance notes, bottle and variant configuration, a shopping cart, checkout, delivery-capacity handling, and an administrative panel.

## Application structure

- **Laravel** provides routing, database models, validation, order processing, and server-side business services.
- **Inertia.js and Vue 3** power the storefront interface.
- **Filament** provides administration for catalog and order data.
- **SQLite/MySQL support** follows the database configuration in Laravel's environment settings.

The detailed domain model, database schema, services, and route boundaries are documented in [architecture.md](architecture.md).

## Local development

Requirements: PHP 8.3+, Composer, Node.js, npm, and a configured database.

```bash
git clone https://github.com/MuhammadIbrahimli/FirdousParfums.git
cd FirdousParfums
composer install
```

Create a local environment file and configure the database:

```bash
cp .env.example .env
php artisan key:generate
```

Install frontend dependencies and start the Vite development server:

```bash
npm install
npm run dev
```

In another terminal, run the Laravel development server:

```bash
php artisan serve
```

Apply database migrations after configuring the database:

```bash
php artisan migrate
```

## Orders and customer data

The storefront creates orders and stores the submitted checkout information. Configure and protect the database and environment secrets appropriately before deploying the application. Do not commit production credentials or customer data.

## License

See [LICENSE](LICENSE).