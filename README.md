# FIECfy API

API RESTful em Laravel 11 + MySQL.

- **API (produção):** https://fiecfy-backend-production.up.railway.app/api
- **Front-end:** https://fiecfy-frontend.vercel.app
- **Usuário de teste:** teste@fiecfy.com / password

## Rodar localmente

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```