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

## Etap 3 – API CRUD

- **Agent:** wygenerował i wypełnił `StoreNoteRequest`, `UpdateNoteRequest` (reguły z `sometimes` dla PATCH)
  i `NoteResource` (jawna lista pól), przygotował plik `notes.http` dla VS Code REST Client oraz testowego
  użytkownika z tokenem, a po każdej metodzie testował endpointy curlem i robił review. Uruchomił też Pinta.
- **Ja:** napisałem trasę `Route::apiResource` pod `auth:sanctum` i cały `NoteController` – metoda po metodzie
  (`index`, `store`, `show`, `update`, `destroy`), z `strict_types` i typami zwracanymi.
- **Po review:** poprawiłem m.in. zbiorczy `update` przez relację (`$user->notes()->update()` zmieniał wszystkie
  notatki użytkownika zamiast jednej), niepotrzebną walidację w `destroy`, złą kolejność `latest()` w zapytaniu
  i brakujące importy. Zobaczyłem na własne oczy lukę IDOR (dostęp do cudzej notatki po ID), którą zamykam w etapie 4.

## Etap 4 – Rejestracja, logowanie, autoryzacja

- **Agent:** prowadził mnie krok po kroku (wskazówki zamiast gotowego kodu), robił review i po każdej zmianie
  testował endpointy curlem – także „złośliwie”: cudze ID, błędne dane, pomiar czasów odpowiedzi.
  Sprawdzał zachowanie frameworka w kodzie `vendor/` (np. że `Hash::check(x, null)` nie liczy bcrypta,
  kolejność obsługi wyjątków) i uruchamiał Pinta przed commitami. Na moją prośbę podał gotowy kod logowania.
- **Ja:** napisałem `AuthController` (`register`, `login`, `logout`), Form Requesty, `UserResource`,
  oba limity w `RateLimiter`, `NotePolicy`, autoryzację w kontrolerze i w `UpdateNoteRequest` oraz
  ujednolicenie 404 w `bootstrap/app.php`. Sam zdecydowałem o 404 zamiast 403, 401 przy złym logowaniu
  i o załataniu timing attacku.
- **Po review:** poprawiłem kilka brakujących importów (`use`), bitowe `|` zamiast sklejania stringów w kluczu limitera,
  limit liczony tylko po e-mailu (pozwalał zablokować konto ofiary) i `Gate::inspect` bez `return` –
  test pokazał, że mimo „zabezpieczenia” inny użytkownik nadal mógł edytować cudzą notatkę.
  Review wyłapał też, że 422 przy walidacji i treść komunikatu 404 zdradzały istnienie cudzych notatek.

## Etap 5 – Testy

- **Agent:** zaproponował PHPUnit i SQLite w pamięci (decyzja moja), objaśniał narzędzia testowe Laravela
  i robił review. Po każdym teście uruchamiał **testy mutacyjne** – celowo psuł kod aplikacji (np. wyciek hasła
  w `UserResource`, `Gate::inspect` bez `return`, 403 zamiast 404) i sprawdzał, czy test zrobi się czerwony.
  Na moją prośbę napisał `setUp()` w `NoteAuthorizationTest`.
- **Ja:** napisałem wszystkie 19 testów: rejestracja, logowanie, enumeracja kont, rate limiting, logout,
  zakres listy notatek, mass assignment, CRUD właściciela i ochrona przed IDOR. Napisałem też poprawkę
  błędu 500 w limiterze, który znalazł mój test.
- **Po review:** poprawiłem test opisujący nie nasze API (`token_type`, `expires_in`), wysyłanie hasha zamiast
  hasła w teście limitu, porównywanie tylko `message` zamiast całej odpowiedzi, `$response->` zamiast `$this->`
  dla asercji PHPUnit oraz wywołanie `parent::setUp()` w testach. Poznałem pułapkę cache guarda między
  requestami w jednym teście (`forgetGuards()`).

## Etap 6 – Angular

- **Agent:** zaproponował plan (Angular 22 w kontenerze, `localStorage`, Reactive Forms – decyzje moje), sprawdzał
  generatory przez `--dry-run`, objaśniał nowe pojęcia (DI, Observable, signals, interceptor, guard) i robił review
  po każdym kroku. Na moją prośbę podał gotowy kod komponentu logowania, obsługi 401 w interceptorze i listy notatek
  – z wyjaśnieniem każdej linijki. Zdiagnozował serwer `ng serve`, który nie wykrył zmiany pliku.
- **Ja:** napisałem `AuthService`, guard, trasy, dodawanie, usuwanie i edycję notatek, stronę rejestracji
  (z własnym sprawdzaniem zgodności haseł) i obsługę błędów 422. Sam zawęziłem porty dev do 127.0.0.1
  i przeprowadziłem eksperyment XSS: `{{ }}`, `[innerHTML]` z sanitizerem i `bypassSecurityTrustHtml`, który
  pozwolił odczytać token.
- **Po review:** poprawiłem m.in. trasy wpisane do dekoratora `@Component`, import `environment.development`
  zamiast `environment` i wewnętrzny import `inject`, wspólny signal błędu ukrywający całą listę, `formControlName`
  niezgodny z formularzem oraz `RouterLink` zaimportowany, ale niedodany do `imports`. Zauważyłem, że guard można
  obejść fałszywym tokenem – co pokazało, że dane chroni backend, a guard to tylko UX.
