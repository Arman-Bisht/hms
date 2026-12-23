# Client demo walkthrough

The five specialties are Surgical, Medical, Gynaecology & Obstetrics, Orthopaedics, and Urology.

## Sign in by role

Each staff member signs in with their own account on the same sign-in page. The account selects the dashboard, menu, and allowed actions.

| Demo login | Dashboard | Access |
| --- | --- | --- |
| `admin` | Admin Dashboard | Patient and ward workflows, billing, reports, user accounts, permissions, and setup |
| `doctor` | Doctor Dashboard | Patients, specialty admissions, discharged stays, and bed occupancy |
| `billing` | Billing Dashboard | Invoices, payments, settlement, cash close, and billing reports |
| `nurse` | Ward Dashboard | Ward status, admissions, and discharges |
| `reception` | Reception Dashboard | Patient registration, admission, and front-desk payments |

In **User Accounts**, assign the **Accountant** role to a billing login. In **Permissions**, select the role to edit its grants. On a fresh installation, staff permissions are assigned by an administrator or populated by the demo seeder.

## Register and admit a patient

1. Sign in with an account that has patient and admission permissions.
2. Open **Patients**, register a patient, and open their chart.
3. Select **Admit**, choose a specialty and a free bed, and save.
4. Open the specialty in the sidebar and confirm the patient appears. The bed is occupied until discharge.

## Bill and discharge

1. From the stay, choose **New Inpatient Invoice**. Add billable services, save, and record a payment.
2. Open **Print** on the invoice to print or save it as a PDF. Use **Final Settlement** to review and settle remaining invoices.
3. Return to the stay, choose **Discharge**, and verify that the bed becomes available again.
4. Open the stay from **Discharges** and choose **Print Discharge Summary**.

## Run a report

Open **Reports** and choose **Admissions and Discharges**, **Bed Occupancy**, **Billing Day Book**, **Outstanding Balances**, or **Doctor Shares**. Apply any available date and specialty filters, then choose **Print Report**. The day book also supports CSV export.

## Local demo data

Run migrations against the intended database before opening the app. To populate a separate demonstration database with example patients, stays, and invoices:

```sh
php artisan migrate --seed
php artisan db:seed --class=IndianHospitalDemoSeeder
```

Existing stays without a recorded specialty display as **Unassigned**.
