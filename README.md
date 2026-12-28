git # Domenix

Sistem za podnošenje i obradu zahteva za registraciju internet domena.
Projekat iz predmeta Uvod u softversko inženjerstvo (RAF, 2026/27).

Autorka: Isidora Crkvenjakov, 057/2024

Klijent podnosi zahtev za registraciju domena (naziv, ekstenzija, vlasnik i kontakti, DNS serveri).
Operater proverava zahtev, ispravlja podatke, odbija ga ili ga prosleđuje registru i preuzima ishod.
Registar je simuliran, sa ponovljivim ishodima. Administrator vodi korisničke naloge i naručioce.

## Okruženje

Projekat se pokreće u istom okruženju kao na vežbama (XAMPP na Windows-u), bez Docker-a.

| Alat | Verzija |
|---|---|
| XAMPP | 8.2.12 (PHP 8.2.12, MariaDB 10.4.32, Apache 2.4.58) |
| Composer | 2.x |
| Node.js / npm | 24.x / 11.x |
| Git | 2.x |
| Laravel | 12 (Breeze za prijavu, Sanctum za API) |

PHP proširenja koja moraju biti uključena u `C:\xampp\php\php.ini`: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`,
a za testove i `pdo_sqlite` i `sqlite3` (testovi rade nad SQLite bazom u memoriji).
Provera: `php -m`. Ako proširenje nedostaje, ukloni `;` ispred reda `extension=...` u `php.ini`.

## Pokretanje svežeg klona

1. U XAMPP Control Panel-u pokreni **MySQL** (i **Apache**, ako koristiš phpMyAdmin).
2. Preuzmi projekat i instaliraj zavisnosti:

   ```
   git clone https://github.com/icrkvenjakov5724it-cmyk/domenix.git
   cd domenix
   composer install
   npm install
   npm run build
   ```

3. Napravi `.env` i ključ aplikacije:

   ```
   copy .env.example .env
   php artisan key:generate
   ```

   `.env.example` je podešen za XAMPP: `DB_CONNECTION=mariadb`, baza `domenix`, korisnik `root` bez lozinke, jezik `sr`.

4. Napravi bazu i napuni je demo podacima:

   ```
   php artisan migrate --seed
   ```

   Ako baza `domenix` ne postoji, komanda nudi da je napravi (odgovori `yes`).
   Bazu možeš napraviti i u phpMyAdmin-u, sa kodnom stranom `utf8mb4_unicode_ci`.
   Za vraćanje na početne demo podatke: `php artisan migrate:fresh --seed` (briše sve podatke).

5. Pokreni aplikaciju:

   ```
   php artisan serve
   ```

   Aplikacija je na http://127.0.0.1:8000. Zaustavljanje: `Ctrl+C` u terminalu.
   Tokom izmena izgleda umesto `npm run build` može da radi `npm run dev` u drugom terminalu.

## Demo nalozi

Lozinka za sve naloge je `password`. Podaci su izmišljeni.

| E-adresa | Uloga | Naručilac |
|---|---|---|
| `admin@domenix.test` | administrator | — |
| `marija.petrovic@alfapro.test` | klijent | Alfapro IT d.o.o. |
| `dragan.djordjevic@stolarija.test` | klijent | Stolarska radionica Đorđević |
| `milica.markovic@domenix.test` | operater | — |
| `petar.ilic@domenix.test` | operater, **neaktivan** | — |

Demo podaci sadrže šest ekstenzija (`.info` je neaktivna), kontakte oba naručioca, pet domena
(dva aktivna, istekao u grace periodu, čeka brisanje, obrisan) i zahteve u statusima
Podnet, Spreman za prosleđivanje, Odbijen i Registracija neuspešna.

Simulirani registar:
- nazivi `admin`, `alfa`, `registar`, `rnids`, `test` i `www` su rezervisani (`config/domenix.php`);
- naziv koji počinje sa `fail-` daje neuspešnu registraciju;
- svaki drugi dostupan naziv se uspešno registruje;
- produženje domena iz `locked_domains` (`config/domenix.php`, demo: `kafedunav.net`) ne uspeva, a ostala uspevaju.

**Ove seedere ne pokretati na javnom serveru**, jer prave administratora sa poznatom lozinkom.

## Slučajevi upotrebe u aplikaciji

| Slučaj upotrebe | Uloga | Rute | Kontroler |
|---|---|---|---|
| UC1 Podnošenje zahteva za registraciju | klijent | `registration-requests.*` | `RegistrationRequestController` |
| UC2 Pregled i odlučivanje o zahtevu | operater | `review-requests.index`, `show`, `edit`, `update`, `mark-ready`, `return-to-review`, `reject` | `RequestReviewController` |
| UC3 Prosleđivanje i ishod registracije | operater | `review-requests.forward`, `fetch-outcome` | `RequestReviewController` |
| UC4 Produženje registracije | klijent, operater | `domains.renew`, `domains.renew.store`; `review-requests.forward`, `fetch-outcome`, `reject` | `RenewalController`, `RequestReviewController` |

CRUD resursi: korisnici (`UserController`, administrator), naručioci (`CustomerController`, administrator),
ekstenzije (`DomainExtensionController`, operater), kontakti (`ContactController`, klijent i operater).
Spisak svih ruta: `php artisan route:list`.

## REST API: katalog ekstenzija

| Metoda | Ruta | Pristup | Uspeh |
|---|---|---|---|
| GET | `/api/domain-extensions` | javno | 200, lista u `data` |
| GET | `/api/domain-extensions/{id}` | javno | 200 |
| POST | `/api/domain-extensions` | token aktivnog operatera | 201 |
| PUT | `/api/domain-extensions/{id}` | token aktivnog operatera | 200 |
| DELETE | `/api/domain-extensions/{id}` | token aktivnog operatera | 204 |

Greške: 401 bez tokena, 403 za drugu ulogu ili neaktivan nalog, 404 nepostojeći zapis,
409 brisanje korišćene ekstenzije, 422 greška validacije. Poruke su na srpskom, u JSON-u.

Token za operatera se pravi u `php artisan tinker`:

```
App\Models\User::where('email', 'milica.markovic@domenix.test')->first()->createToken('demo')->plainTextToken
```

Primeri (PowerShell, dok radi `php artisan serve`):

```
curl.exe -i http://127.0.0.1:8000/api/domain-extensions
curl.exe -i -X POST http://127.0.0.1:8000/api/domain-extensions -H "Accept: application/json" -H "Authorization: Bearer TOKEN" -d "name=edu.rs" -d "description=Obrazovne ustanove" -d "is_active=1"
```

## Testovi i stil koda

```
php artisan test
php artisan test --filter=StoreRegistrationTest
php artisan test tests/Unit/DomainLabelTest.php
vendor/bin/pint --test
```

Prva komanda pokreće sve testove, druga i treća jedan test. Pint proverava stil koda bez izmena
(`vendor/bin/pint` bez `--test` ispravlja stil).

GitHub Actions (`.github/workflows/ci.yml`) pri svakom push-u na bilo koju granu i pri pull request-u
pokreće Pint i testove. Ako bilo šta padne, CI status je neuspešan.

## Licenca

MIT, videti [LICENSE](LICENSE).
