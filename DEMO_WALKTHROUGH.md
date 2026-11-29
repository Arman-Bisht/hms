# 5-Minute Client Demo Walkthrough — City Care Multi-Speciality Hospital (25 Beds)

**Live Demo URL:** `http://localhost:8082`

## Demo Credentials (Strict Least-Privilege RBAC)

| Role | Username | Password | What to Showcase |
|---|---|---|---|
| **Reception (OPD)** | `reception` | `CityCare#Rec26!` | Walk-in registration, Aadhaar/ID field, OPD Token Queue, Token Slip print, Front Desk billing |
| **Doctor** | `doctor` | `CityCare#Doc26!` | Pre-filtered queue for **Dr. Rajesh Sharma**, Consultation notes, Prescriptions, Lab orders |
| **Nurse (IPD)** | `nurse` | `CityCare#Nur26!` | 24-bed Ward Board across 4 wards, Admit to vacant bed, Vitals & IPD chart |
| **Billing / Accountant** | `billing` | `CityCare#Bil26!` | Part payment (Cash/UPI/Card/Insurance-TPA), Final Settlement, Shift Cash Close |
| **Admin** | `admin` | `CityCare#Adm26!` | Executive Dashboard, Day Book (₹ & doctor share), 96-Permission RBAC matrix |

> **Pre-loaded Indian Hospital Data:**
> - **5 Doctors:** Dr. Rajesh Sharma (General Medicine, ₹400), Dr. Priya Nair (Gynaecology, ₹600), Dr. Vikram Deshmukh (Orthopaedics, ₹700), Dr. Ananya Kulkarni (Paediatrics, ₹300), Dr. Suresh Iyer (Surgery, ₹650)
> - **24 Beds / 4 Wards:** General Ward (`GW-01`..`GW-10`, ₹800/day), Semi-Private (`SP-01`..`SP-06`, ₹1,800/day), Private Room (`PV-01`..`PV-04`, ₹3,500/day), ICU (`ICU-01`..`ICU-04`, ₹6,500/day) — 6 currently occupied, 18 free

---

## 5-Minute Live Click Script

### Minute 1 — Walk-in Registration & OPD Token (`reception`)
1. Sign in at `http://localhost:8082` as **`reception`** (`CityCare#Rec26!`). Notice the clean Indian-hospital sidebar (no ICTCore/Video clutter).
2. Click **OPD & Front Desk → Patients → Register patient** (`/patients/create`):
   - Enter Name: `Priya Deshpande`, Phone: `+91 98451 99001`, Sex: `Female`, City: `Bengaluru`, and **Aadhaar / ID No.**: `5511 2233 4455` (normalized automatically to `5511-2233-4455`; optional for quick walk-ins).
   - Click **Register patient**.
3. Click **OPD → Token Queue** (`/opd/queue`):
   - Note the 8 pre-seeded OPD visits for today.
   - In the **Walk-in patient** bar at the top, select `Priya Deshpande`, Doctor `Dr. Rajesh Sharma`, Visit `First visit`, keep **Bill fee** checked, and click **Issue token**.
   - Click **Token slip** on the new row → thermal 72mm slip opens with `City Care Multi-Speciality Hospital (25 Beds)` header, token number, and **₹400.00** visit fee. Hit `Ctrl+P` to show instant browser print (zero server PDF lag).

### Minute 2 — Doctor Consultation & Orders (`doctor`)
1. **Sign out** and sign in as **`doctor`** (`CityCare#Doc26!`).
2. Click **OPD → Token Queue** — it opens automatically filtered to **Dr. Rajesh Sharma**'s patients!
3. Click **Call in** on `Priya Deshpande`, then click **Consult**:
   - Enter Vitals (`BP (mm Hg): 120/80`, `Pulse (/min): 78`, `Temperature (°F): 98.6`), **Presenting complaint** (`Fever with body ache for 2 days`), **Provisional diagnosis** (`Acute viral fever`), and under **Orders → Lab tests to request** select `Complete Blood Count (CBC)` (optionally click **Write prescription**).
   - Click **Save and discharge** (completes the visit and logs the consultation + lab request onto the patient's chart).
   - Open the patient's chart (**Full chart** link in the sidebar card, `/patients/{id}`) to show the unified OPD + Lab + Billing view. Notice Billing/Admin menus are hidden from the doctor.

### Minute 3 — IPD Admission & 24-Bed Ward Board (`nurse`)
1. **Sign out** and sign in as **`nurse`** (`CityCare#Nur26!`).
2. Click **IPD & Clinical → Wards & Beds → Bed Board** (`/beds`):
   - Show the **24 beds across 4 wards** (`18 free of 24` — General Ward, Semi-Private, Private Room, ICU).
   - Click **Admit** next to a vacant bed (e.g., `GW-03` in General Ward or `PV-02` in Private Room), select `Priya Deshpande`, and click **Admit** (`/admissions/create`).
   - Show **Admissions** (`/admissions`) — the bed flips instantaneously to **Occupied** with atomic row locking (prevents double-booking a bed).

### Minute 4 — Part Payment, Final Settlement & Instant Print (`billing`)
1. **Sign out** and sign in as **`billing`** (`CityCare#Bil26!`).
2. Click **Billing & Accounts → Invoices** (`/invoices`):
   - Open an unpaid/part-paid invoice (or raise an IPD invoice for `Priya Deshpande` using `General Ward Bed (per day)` × 2 at ₹800 = ₹1,600 + `IPD Nursing & IV Charges` × 2 = ₹900).
   - Under **Take a payment**, record a **Part Payment** of `₹1,000` using mode **UPI** (reference `UPI-GPay-9021`) — status updates live to **Part paid** with remaining balance in `₹`.
3. Click **Front Desk Cash → Final Settlement** (`/settlement`), pick `Priya Deshpande` (or `Harish Gowda`, who already has an open IPD balance):
   - Settle the remaining balance via **Cash** or **Insurance/TPA** (`Final settlement`).
   - Click **Print Statement** (`Ctrl+P`) or open the invoice's **Print** link (`/invoices/{id}/print`) to demonstrate the clean A4 hospital receipt.
   - Open **Admissions** → click the eye icon on any stay (`/admissions/{id}`) → click **Print Discharge / Stay Summary** (`Ctrl+P`) to show the clean `@media print` IPD summary.

### Minute 5 — Admin Financial Oversight & 96-Permission RBAC (`admin`)
1. **Sign out** and sign in as **`admin`** (`CityCare#Adm26!`).
2. Highlight the **Dashboard** (`/dashboard`): total patients, doctors, **6 of 24 beds occupied (25%)**, and total `₹` received.
3. Click **Billing & Accounts → Front Desk Cash → Day Book** (`/day-book`):
   - Show Department-wise revenue split across **Private / Panel / Charity**, **UPI / Bank transfer**, **Cash**, **Card**, and **Insurance / TPA / Other**, plus **Doctor share vs. Hospital share** per line item and 1-click **Export CSV**.
4. Click **Administration → Users and Roles → Permissions** (`/permission`) to show the **96-permission RBAC matrix** across all 7 hospital roles, explaining how each staff login we just toured was locked strictly to its own workflow.

---

## 1-Command Demo Reset Between Client Meetings

To wipe test entries made during a meeting and restore the clean 24-bed Indian hospital baseline:

```bash
docker compose exec -T app php artisan migrate:fresh --seed --no-interaction && docker compose exec -T app php artisan db:seed --class=IndianHospitalDemoSeeder --no-interaction
```
