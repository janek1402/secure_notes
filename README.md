# SecureNotes

Aplikacja do notatek z logowaniem i (docelowo) weryfikacją dwuetapową TOTP.
Backend: Laravel 12 (REST API, Sanctum), frontend: Angular, baza: MySQL 8.4 – wszystko w Dockerze.

> Projekt w trakcie budowy.

## Uruchomienie

```bash
cp .env.example .env            # set your own DB passwords
cp backend/.env.example backend/.env
# copy DB_DATABASE / DB_USERNAME / DB_PASSWORD from .env into backend/.env
docker compose up -d
docker compose exec php composer install
docker compose exec php php artisan key:generate
docker compose exec php php artisan migrate
curl http://localhost:8000/api/ping   # {"status":"ok"}
```

## Jak korzystałem z AI

Dziennik współpracy z agentem AI jest w osobnym pliku: [AI_USAGE.md](AI_USAGE.md).
