STRUKTURA
- `fantasy-football-api/` - poslužiteljska aplikacija (PHP 8, REST sučelje)
  - `index.php` - ulazna točka
  - `src/Router.php` - usmjerivač
  - `src/middleware/AuthMiddleware.php` - provjera tokena JWT
  - `src/controllers/` - upravljači (autentikacija, momčad, igrači, lige, transferi, početna stranica, administracija)
  - `src/services/` - dohvat igrača s Wikipedije i uvoz iz datoteke CSV
  - `src/config/Database.php` - veza prema bazi podataka (PDO)
  - `database/schema.sql` - shema baze podataka (MySQL)
  - `database/seed.php` - početni podaci i administratorski račun
- `FantasyFootball/` - klijentska aplikacija (Vue.js 3, Pinia, Vue Router, Axios, Vite)

FRONTEND
cd FantasyFootball
npm install
npm run dev

ADMINISTRATORSKI RAČUN
- e-pošta: `admin@ff.hr`
- lozinka: `admin123`

JWT TOKEN
Tajni ključ za potpisivanje JWT i podaci za spajanje na bazu zapisani su izravno u kodu, prije stvarne uporabe
treba ih premjestiti u konfiguraciju izvan repozitorija.