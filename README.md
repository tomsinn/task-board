# Start Development Server

## Laravel Sail

```bash
sail up -d
```
```bash
sail down
```

## NPM

```bash
sail npm run dev
```

## Reset Database

Refreshes the database and runs seeders.

```bash
sail php artisan migrate:fresh --seed
```

## PHP Stan

```bash
sail bin phpstan analyse
```
