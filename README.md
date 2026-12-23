# ICTHospital

This client edition of ICTHospital supports patient registration, inpatient admissions and discharges, billing, and reporting.

- Admit patients under Surgical, Medical, Gynaecology & Obstetrics, Orthopaedics, or Urology. Review each specialty's admissions, bed availability, and discharge history.
- Raise invoices, take part payments, settle balances, and close the cashier's shift.
- Print patient cards, wristbands, invoices, discharge summaries, and operational and billing reports. Export the billing day book as CSV.
- Configure users and permissions, hospital details, branches, doctors, wards, beds, services, and prices from the setup screens.

Existing database schemas and historical records are retained for upgrades. Run `php artisan migrate` on the target database to add specialty tracking. Existing stays without a specialty appear as **Unassigned**.

See the [client demo walkthrough](DEMO_WALKTHROUGH.md) for an end-to-end example. Graphify can answer structural code questions with `graphify query "<question>" --budget 600`. Refresh the local graph with `graphify update .`.

Built by [ICT Vision](https://ict.vision), part of [ICT Innovations](https://www.ictinnovations.com).

**What changed in the schema**

The original tables packed repeating data into single columns: every drug on a
prescription in one varchar, every test on a lab request in another, every charge on an
invoice in a third with the prices in a fourth, matched by position. Four child tables
replace those, and each legacy column is still written with a readable summary so
anything reading it keeps working:

`prescription_medicine`, `lab_test`, `pharmacy_sale_item`, and `invoice_item` with
`invoice_payment` alongside it.

Names and prices are copied onto each line rather than only referenced. A prescription,
a lab result and an invoice are records of what was written, measured and charged on a
given day, and they must not change when a catalogue or price list is next edited.

**Permissions**

The permission catalogue in `config/hospital_permissions.php` covers Admin, Doctor, Nurse, Receptionist, and Accountant. Admin is granted everything by
the seeder; the other roles start with nothing and are granted what they need on the
permissions screen. The menu hides what a role cannot open, so nobody is offered a link
that bounces them.

If you are upgrading an install that came from ICTSchool, its permission table still
holds the old student and class rights and none of the hospital ones. Run this once
after migrating, or every role including Admin will be locked out of every screen:

```bash
php artisan hospital:sync-permissions          # add what is missing, grant it to Admin
php artisan hospital:sync-permissions --prune  # also clear the school leftovers
```

It never re-grants a right that was deliberately taken away, so it is safe to re-run.

**Concurrency**

Every check that guards a write now holds a row lock for the life of the transaction
that does the writing: appointment slots, bed occupancy, pharmacy stock, invoice
balances and patient id allocation. Two people pressing the same button at the same
moment get one success and one refusal rather than two successes.

The test suite runs on sqlite, where row locks are a no-op, so it cannot demonstrate the
races themselves. It covers the transaction boundaries and the arithmetic around them;
the locks are exercised by MySQL and MariaDB.

**What is not finished**

- Patient deposits and operation theatre payments have tables and models but no screens.
  Both are planned
- Reporting covers outstanding lab work, drug usage, debtors, bed occupancy, the day
  book, doctor shares and OPD history. Anything else still means querying the database
- Payroll, a patient self-booking portal and thumb-scanner registration are not built
- Video visits open rooms on a Jitsi Meet server; the patient link is copied and sent by
  hand, because one-off SMS through ICTCore is campaign based

**Before you put real patients in it**

The clinical screens are new. They have automated coverage rather than production miles,
and a hospital system is not the place to find out what that difference is worth. If you
are weighing ICTHospital up for live use, please
[get in touch](https://www.icthospital.com) so we can talk about your data and your
migration.

Two practical things to do first. Change the `admin` password, which ships as `123456`.
And if you are upgrading an install that came from ICTSchool, run
`php artisan hospital:sync-permissions` after migrating, or every role including Admin
will be locked out of every screen.

## Requirements

- PHP 8.2 or newer
- MySQL or MariaDB
- Composer

## Installation

```bash
git clone https://github.com/ictinnovations/ICTHospital.git
cd ICTHospital
composer install
cp .env.example .env
php artisan key:generate
php artisan passport:keys
```

Set your database in `.env`, then:

```bash
php artisan migrate --seed
php artisan serve
```

`passport:keys` writes `storage/oauth-private.key` and `storage/oauth-public.key`. They
are secrets, they are in `.gitignore`, and the API guard returns a server error until
they exist.

### Docker

A development environment is included:

```bash
docker compose up -d
docker compose exec app php artisan migrate --seed
```

The application is then on http://localhost:8082.

## Schema modernisation

The schema was carried over from the original application exactly as it was, which means
dates stored as `varchar(100)` and relationships stored as a loose string holding the
parent row's id. Nothing stopped a bad date or an appointment pointing at a patient who
had been deleted.

`hospital:modernise-schema` fixes both, and refuses to do either one blindly:

```bash
php artisan hospital:modernise-schema           # report only, changes nothing
php artisan hospital:modernise-schema --apply   # make the safe changes
```

A date column is converted to `DATE` or `DATETIME` only if every value in it parses. A
relationship becomes a real foreign key only if every value is numeric and matches a row
in the parent table. Anything else is skipped and reported with the reason, so you can
clean the data and run it again. On a clean database it converts 41 date columns and adds
16 foreign keys.

The same work runs from a migration, so `php artisan migrate` upgrades an existing
install. Read the report before applying it to live data, and take a backup.

### The school tables are gone

Thirty-three tables came across with the fork and describe a school rather than a
hospital: students, classes, sections, subjects, exams, marks, GPA rules, timetables,
admissions, library books, dormitories, and the family fee voucher chain. Their
migrations have been removed, so a fresh install never creates them, and a migration
drops them from a database that already has them.

```bash
php artisan hospital:remove-school-tables           # report only
php artisan hospital:remove-school-tables --apply   # drop the empty ones
```

A table is only dropped when it is empty. Anything holding rows is left alone and
reported, so no migration quietly deletes data. Add `--force` if you want them gone
regardless. A clean install is 84 tables, down from 117.

## Communications

SMS and voice run through [ICTCore](https://github.com/ictinnovations/ictcore), our own
open source communications framework, configured in Settings. Video consultation targets
LiveKit. None of these are required to run the core system.

Two scheduled jobs use it:

```bash
php artisan hospital:payment-reminder                  # patients with an outstanding balance
php artisan hospital:appointment-reminder              # patients due in tomorrow
php artisan hospital:appointment-reminder --days=0     # patients due in today
```

Both report why they did nothing rather than failing, so they are safe to put on cron
before ICTCore is configured.

## Contributing

Issues and pull requests are welcome. For bug reports, the PHP version, database version
and the exact error message help more than anything else.

Run the route smoke test after any significant change. It signs in, requests every
route that takes no parameters, and reports the status codes:

```bash
bash smoke-test.sh
```

The current baseline is 33 pages serving, no server errors.

## Related projects

- [ICTSchool](https://github.com/ictinnovations/ICTSchool) - school management
- [ICTCore](https://github.com/ictinnovations/ictcore) - communications framework
- [ICTFax](https://github.com/ictinnovations/ictfax) - fax server on FreeSWITCH
- [ICTDialer](https://github.com/ictinnovations/ictdialer) - auto dialer and campaigns
- [ICTPBX Community Edition](https://github.com/ictinnovations/ictpbx-community-edition) - multi-tenant IP PBX

Full list: [ictinnovations.com/projects](https://ictinnovations.com/projects/)

## Licence

GNU General Public License v3.0 - see [LICENSE](LICENSE).

Copyright (c) ICT Innovations.

---

Developed by Tahir Almas, [ICT Innovations](https://www.ictinnovations.com).
