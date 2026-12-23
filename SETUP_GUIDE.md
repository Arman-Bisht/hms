# Local Setup & Demo Credentials Guide

Complete setup guide for running the **City Care Multi-Speciality Hospital** HMS locally for development or live client demonstrations.

- **Walkthrough Script:** [DEMO_WALKTHROUGH.md](DEMO_WALKTHROUGH.md)
- **Production VPS Guide (Nginx + PHP-FPM + Cloudflare Proxy + R2 Backups):** [DEPLOYMENT.md](DEPLOYMENT.md)

---

## 1. Demo Login Credentials (`IndianHospitalDemoSeeder`)

All 5 demo accounts sign in on the main login page (`http://localhost:8082/`) and map to role-scoped dashboards and permissions defined in [IndianHospitalDemoSeeder.php](database/seeders/IndianHospitalDemoSeeder.php):

| Role | Staff Name | Username (`login`) | Password | Role Group | Key Access |
|---|---|---|---|---|---|
| **Admin** | Vikram Mehta | `admin` | `CityCare#Adm26!` | `Admin` | All permissions, Admin Dashboard, reports, user accounts, RBAC matrix, hospital setup |
| **Reception (OPD)** | Neha Kapoor | `reception` | `CityCare#Rec26!` | `Receptionist` | Patient register/edit, view/add admissions, beds/wards/doctors view, front-desk billing (`payment_add`, `invoice_view`, `cash_close`) |
| **Doctor** | Dr. Rajesh Sharma | `doctor` | `CityCare#Doc26!` | `Doctor` | Doctor Dashboard, `patient_view`, `admission_view`, `bed_view`, `ward_view`, `doctor_view` |
| **Nurse (IPD)** | Anjali Menon | `nurse` | `CityCare#Nur26!` | `Nurse` | Ward Dashboard, `patient_view`, `admission_view`, `admission_add`, `admission_discharge`, `bed_view`, `ward_view` |
| **Billing / Accountant** | Suresh Nair | `billing` | `CityCare#Bil26!` | `Accountant` | Billing Dashboard, invoices, part/final payments, payment reports, doctor share view/approve, `cash_close`, `cash_close_all_users` |

> **Security Note:** Initial seeding (`migrate --seed`) creates `admin` with default password `123456`. Running `IndianHospitalDemoSeeder` immediately replaces `123456` with `CityCare#Adm26!` and enforces least-privilege grants across the other roles.

---

## 2. Option A — Docker Setup (Recommended, Zero Local PHP/DB Required)

### Prerequisites
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (running)
- Git

### First-Time Setup

1. **Clone the repository and enter the folder:**
   ```bash
   git clone https://github.com/Arman-Bisht/hms.git hospital-hms-demo
   cd hospital-hms-demo
   git checkout feat/indian-hospital-demo
   ```

2. **Create `.env` from `.env.example`:**
   - **macOS / Linux / Git Bash:**
     ```bash
     cp .env.example .env
     ```
   - **Windows PowerShell:**
     ```powershell
     Copy-Item .env.example .env
     ```

3. **Configure `.env` for the Docker `mariadb:11` (`db`) container:**
   Update these keys in `.env` (matching [docker-compose.yml](docker-compose.yml)):
   ```dotenv
   APP_ENV=local
   APP_DEBUG=false
   APP_TIMEZONE=Asia/Kolkata
   APP_URL=http://localhost:8082

   DB_CONNECTION=mysql
   DB_HOST=db
   DB_PORT=3306
   DB_DATABASE=icthospital
   DB_USERNAME=icthospital
   DB_PASSWORD=icthospital
   ```
   *(Set `APP_DEBUG=true` while developing if you want detailed exception pages.)*

4. **Start Docker containers:**
   ```bash
   docker compose up -d
   ```
   Wait ~5–10 seconds for `icthosp-db` to report `healthy` (`docker compose ps`).

5. **Install dependencies, generate keys, migrate, and seed demo data:**
   ```bash
   docker compose exec -T app composer install --no-interaction
   docker compose exec -T app php artisan key:generate
   docker compose exec -T app php artisan passport:keys
   docker compose exec -T app php artisan migrate --seed --no-interaction
   docker compose exec -T app php artisan db:seed --class=IndianHospitalDemoSeeder --no-interaction
   ```

6. **Enable Fast Demo Mode (Recommended on Windows Docker bind-mounts):**
   Without OPcache CLI and Laravel caches, Docker Desktop on Windows takes ~5–8 seconds per page load; enabling them brings page loads to ~0.1–0.4 seconds.

   - **Windows PowerShell:**
     ```powershell
     $b64 = [Convert]::ToBase64String([Text.Encoding]::ASCII.GetBytes("opcache.enable_cli=1`nopcache.validate_timestamps=0`nopcache.max_accelerated_files=20000`n"))
     $b64 | docker compose exec -T app sh -c "tr -d '\r\n' | base64 -d > /usr/local/etc/php/conf.d/zz-opcache-cli.ini"
     docker compose exec -T app php artisan config:cache
     docker compose exec -T app php artisan route:cache
     docker compose exec -T app php artisan view:cache
     docker compose exec -T app php artisan event:cache
     docker compose restart app
     ```
   - **macOS / Linux / Git Bash:**
     ```bash
     docker compose exec -T app sh -lc "printf 'opcache.enable_cli=1\nopcache.validate_timestamps=0\nopcache.max_accelerated_files=20000\n' > /usr/local/etc/php/conf.d/zz-opcache-cli.ini && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache" && docker compose restart app
     ```

7. **Open in Browser:**
   Visit **`http://localhost:8082/`** and sign in with any account from Section 1.

---

## 3. Option B — Native Local Setup (Without Docker)

### Prerequisites
- PHP `>= 8.2` with extensions (`pdo_sqlite` or `pdo_mysql`, `mbstring`, `zip`, `gd`, `bcmath`, `intl`, `exif`, `openssl`)
- Composer 2
- SQLite (built into most PHP installs, default in `.env.example`) or local MySQL/MariaDB

### Steps
```bash
git clone https://github.com/Arman-Bisht/hms.git hospital-hms-demo
cd hospital-hms-demo
git checkout feat/indian-hospital-demo

composer install --no-interaction
cp .env.example .env
```
If using SQLite (default in `.env.example`), create the SQLite file first:
- **macOS / Linux / Git Bash:** `touch database/database.sqlite`
- **Windows PowerShell:** `New-Item -ItemType File -Force database\database.sqlite`

*(To use local MySQL/MariaDB instead, edit `DB_CONNECTION=mysql` and `DB_*` in `.env`.)*

Then run:
```bash
php artisan key:generate
php artisan passport:keys
php artisan migrate --seed --no-interaction
php artisan db:seed --class=IndianHospitalDemoSeeder --no-interaction
php artisan serve --host=127.0.0.1 --port=8000
```
Open **`http://127.0.0.1:8000/`**.

---

## 4. What the Indian Demo Seeder Pre-Loads

Running `IndianHospitalDemoSeeder` populates:
- **Hospital Branding ([config/hospital.php](config/hospital.php)):** `City Care Multi-Speciality Hospital (25 Beds)`, currency `₹` (`INR`), timezone `Asia/Kolkata`, optional ICTCore/Video add-ons hidden (`HOSPITAL_SHOW_COMM_ADDONS=false`).
- **5 Specialties / Departments:** `Medical`, `Gynaecology & Obstetrics`, `Orthopaedics`, `Urology`, `Surgical`.
- **5 Doctors:** Dr. Rajesh Sharma (`Medical`, linked to `doctor` login), Dr. Priya Nair (`Gynaecology & Obstetrics`), Dr. Vikram Deshmukh (`Orthopaedics`), Dr. Ananya Kulkarni (`Urology`), Dr. Suresh Iyer (`Surgical`).
- **24 Beds across 4 Wards:**
  - General Ward: `GW-01` – `GW-10` (10 beds, ₹800/day)
  - Semi-Private: `SP-01` – `SP-06` (6 beds, ₹1,800/day)
  - Private Room: `PV-01` – `PV-04` (4 beds, ₹3,500/day)
  - ICU: `ICU-01` – `ICU-04` (4 beds, ₹6,500/day)
- **Patients & Admissions:** 14 sample patients (`CC-1001` – `CC-1014`), 6 active inpatient admissions across all 4 wards, and 1 past discharged stay (`PV-04`).
- **Billing & Insurance Data:** 4 sample IPD invoices (2 part-paid via Cash/UPI/Insurance-TPA, 2 paid via Card/UPI), Star Health TPA & Ayushman Bharat (PM-JAY) rate tiers, and an `Indian Consultant Share (70% OPD / 50% IPD)` policy.

> **Customizing Branding:** Edit `HOSPITAL_NAME`, `HOSPITAL_SHORT_NAME`, `HOSPITAL_ADDRESS`, `HOSPITAL_PHONE`, `HOSPITAL_EMAIL`, `HOSPITAL_WEB`, or `HOSPITAL_LOGO` in `.env`. If config/view caching is enabled, refresh caches afterward:
> ```bash
> docker compose exec -T app php artisan config:cache && docker compose exec -T app php artisan view:cache
> ```

---

## 5. Daily Workflow, Reset & Verification

### Start / Stop Docker Cleanly
- **Start:** `docker compose up -d` (re-run Step 6 above if you want Fast Demo Mode after recreating containers).
- **Stop while preserving database data:**
  ```bash
  docker compose exec -T app php artisan optimize:clear
  docker compose down
  ```
  > **Warning:** Never pass `-v` to `docker compose down` unless you want to delete the `dbdata` MariaDB volume.
- **Stop Docker Desktop completely (Windows):**
  ```powershell
  docker desktop stop
  wsl --shutdown
  ```

### Reset Demo Data Between Client Walkthroughs
```bash
docker compose exec -T app php artisan migrate:fresh --seed --no-interaction && docker compose exec -T app php artisan db:seed --class=IndianHospitalDemoSeeder --no-interaction
```

### Run Automated Tests & Route Smoke Test
```bash
docker compose exec -T app php artisan test
bash smoke-test.sh http://localhost:8082 admin "CityCare#Adm26!"
```

### Troubleshooting Notes
- **419 Page Expired / 405 Method Not Allowed on `/users/login`:** `POST /users/login` has no `GET` handler. Always open or refresh **`http://localhost:8082/`** (`Ctrl+Shift+R`) instead of refreshing `/users/login`, especially after restarting containers.
- **While editing code locally:** Run `docker compose exec -T app php artisan optimize:clear` (and avoid `zz-opcache-cli.ini` with `validate_timestamps=0`) so PHP/Blade edits take effect without restarting `app`.
- **Windows Git Case-Collision (`app/Models/SMS.php`):** Upstream tracks both `app/Models/SMS.php` and `app/Models/Sms.php`, which collide on case-insensitive NTFS/APFS filesystems. Never stage or commit `app/Models/SMS.php` (`git add -- . ':!app/Models/SMS.php'`).
