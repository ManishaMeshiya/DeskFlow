# DeskFlow

Multi-tenant AI helpdesk SaaS built with Laravel, Inertia, React and TypeScript. (Work in progress)

## Tech stack

Laravel · Inertia.js · React · TypeScript · Tailwind CSS · Pest

## Local setup

```bash
git clone https://github.com/ManishaMeshiya/deskflow.git
cd deskflow
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
composer run dev
```

## Demo login

`owner@solemate.test / password`
