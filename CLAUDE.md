# SecureNotes – CLAUDE.md

## O projekcie
SecureNotes to mała aplikacja do notatek z logowaniem i (na końcu) weryfikacją dwuetapową TOTP.
Cel projektu jest **edukacyjny**: uczę się Laravela i Angulara pod rekrutację na stanowisko
Junior PHP Developer (stack: PHP 8.3, Laravel 12, Angular, MySQL, Docker, GitHub Actions).
Projekt będzie pokazywany na rozmowie technicznej, więc muszę rozumieć każdą linijkę.

## Kim jestem
- Student matematyki, znam PHP (CakePHP, Symfony), podstawy SQL, Docker, Git.
- **Laravela i Angulara dopiero się uczę.** Mam mało doświadczenia z testami i REST API.
- Piszę po polsku – odpowiadaj po polsku. Nazwy w kodzie, commity i komentarze w kodzie po angielsku.

## Tryb pracy: najpierw wyjaśnij, potem koduj
1. Zanim cokolwiek napiszesz, przedstaw **krótki plan** kroku i wyjaśnij, *dlaczego* tak.
   Poczekaj na moją akceptację.
2. Gdy pojawia się nowe pojęcie Laravela/Angulara (np. Eloquent, Form Request, Policy,
   Sanctum, interceptor, guard), wyjaśnij je w 2–4 zdaniach i porównaj z Symfony, jeśli się da.
3. Rób **małe kroki** – jeden etap lub jego część naraz, nie generuj całej aplikacji.
4. Pierwszy kontroler, pierwszy test i pierwszy komponent Angulara **piszę sam**.
   Wtedy tylko podpowiadasz i robisz review – nie podawaj gotowego rozwiązania, chyba że poproszę.
5. Po każdym kroku: pokaż, jak to sprawdzić (komenda, request, test) i zaproponuj commit
   z krótkim opisem. Nie commituj sam bez mojej zgody.
6. Gdy coś generujesz, preferuj komendy `artisan make:*` / `ng generate` zamiast pisania plików od zera,
   żebym poznał narzędzia frameworka.
7. Na koniec każdego etapu zadaj mi 2–3 pytania kontrolne, jakie mógłby zadać rekruter.
   Pytania, moje odpowiedzi, Twój komentarz i wzorcową odpowiedź zapisuj w `INTERVIEW_PREP.md`
   (nowa sekcja na każdy etap). Plik jest prywatny – w `.gitignore`, nie commituj go.

## Środowisko
- Pracuję w **WSL** (Linux). **Node.js uruchamiam wyłącznie w Dockerze** – nie zakładaj lokalnego `node`/`npm`/`ng`.
- PHP, Composer, MySQL i Node – wszystko przez Docker / docker compose.
- Wersje: PHP 8.3, Laravel 12, MySQL 8, aktualny Angular (standalone components).

## Struktura repozytorium (docelowa)
```
securenotes/
├── backend/            # Laravel 12 – REST API
├── frontend/           # Angular – SPA
├── docker-compose.yml  # php, mysql, node
├── .github/workflows/  # CI: testy backendu
├── CLAUDE.md
└── README.md
```

## Zasady techniczne
- Backend to **czyste REST API** pod `/api`, odpowiedzi w JSON przez **API Resources**.
- Uwierzytelnianie: **Laravel Sanctum** (tokeny API), instalowane przez `php artisan install:api`.
- Walidacja w **Form Requests**, nie w kontrolerach.
- Autoryzacja przez **Policies** – użytkownik widzi i edytuje tylko swoje notatki.
- Każdy endpoint ma test (Pest lub PHPUnit – wybierz domyślny w Laravel 12 i powiedz który).
- Typy w PHP (`declare(strict_types=1)` tam, gdzie ma sens), typowane właściwości i zwracane wartości.
- Angular: serwis do API (`HttpClient`), interceptor dodający token, guard na chronionych trasach.

## Bezpieczeństwo (ważne – firma robi MFA)
- Nigdy nie zwracaj hasła ani sekretu 2FA w odpowiedzi API.
- Hasła tylko przez hashing Laravela. Limit prób logowania (rate limiting).
- Sekrety w `.env`, `.env` w `.gitignore`. Nie wpisuj prawdziwych haseł ani kluczy do kodu.
- Przy każdym endpoincie zastanów się na głos: kto może go wywołać i co się stanie, gdy poda cudze ID.
- Zwracaj uwagę na OWASP Top 10 (np. mass assignment – `$fillable`, IDOR, XSS w Angularze).

## Dziennik AI
Prowadzimy dziennik **„Jak korzystałem z AI”** w pliku `AI_USAGE.md` (README zawiera tylko link do niego):
po każdym etapie dopisz 1–2 zdania, co zrobił agent, co zrobiłem sam i co poprawiłem po review.
To materiał na rozmowę.

## Aktualny etap
Patrz `PLAN.md` – zaznaczony etap z `[>]` jest bieżący.
