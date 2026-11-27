# Jak korzystałem z AI

Projekt powstaje z pomocą agenta Claude Code. Zasady współpracy są opisane w [CLAUDE.md](CLAUDE.md):
agent najpierw proponuje plan i czeka na akceptację, a kluczowe fragmenty
(pierwszy kontroler, test, komponent Angulara) piszę sam, agent robi tylko review.

Poniżej krótki dziennik po każdym etapie: co zrobił agent, co zrobiłem sam i co poprawiłem po review.

## Etap 1 – Start i Docker

- **Agent:** zaproponował i utworzył konfigurację Dockera (`docker-compose.yml`, Dockerfile PHP 8.3
  z Composerem, `.env` z losowo wygenerowanymi hasłami), uruchomił `composer create-project`
  i `php artisan install:api`, przełączył Laravela z SQLite na MySQL i zdiagnozował konflikty portów
  z lokalnymi instancjami MySQL na Windowsie.
- **Ja:** podejmowałem decyzje (MySQL 8.4, port 3310 na hoście, `PLAN.md` poza repozytorium,
  push na GitHuba wyłącznie przeze mnie – dodatkowo wymuszone regułą `deny` w `.claude/settings.json`)
  i sam napisałem route `GET /api/ping`.
- **Po review:** poprawiłem składnię tablicy PHP (pomyliłem ją z literałem JSON), zrezygnowałem z ręcznego
  `json_encode`, przez który odpowiedź miała `Content-Type: text/html`, i znalazłem błąd, w którym stała
  `JSON_UNESCAPED_UNICODE` (256) trafiła na pozycję argumentu `$status` – endpoint zwracał status HTTP 256.

## Etap 2 – Model i migracja

- **Agent:** wygenerował pliki przez `php artisan make:model Note -mf`, uzupełnił model `Note`
  (`$fillable`, relacja `belongsTo`), relację `hasMany` w `User` i `NoteFactory`, a potem sprawdził
  w tinkerze relacje, blokadę mass assignment dla `user_id` i kasowanie kaskadowe.
- **Ja:** sam napisałem migrację tabeli `notes` (klucz obcy `user_id` z `cascadeOnDelete()`,
  `title` jako `string`, `content` jako `text`). Zaakceptowałem propozycję agenta, żeby pominąć flagę `-c`
  i kontroler napisać samemu w etapie 3.
- **Po review:** migracja przeszła bez poprawek; nauczyłem się sprawdzać SQL przed uruchomieniem
  przez `php artisan migrate --pretend`.
