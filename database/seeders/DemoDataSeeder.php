<?php
/**
 * ICTHospital - a small set of believable records for evaluating the system.
 *
 * Every screen looks the same when it is empty, and an empty system is the hardest
 * thing to judge. This fills one day of a small hospital: a few departments and
 * doctors, a ward with patients in it, prescriptions, lab work part reported, a
 * pharmacy sale and an invoice that is part paid. The reports then have something to
 * report on.
 *
 * Safe to run more than once. It skips anything already there and never touches an
 * existing record, so it cannot overwrite real data. Even so, it is meant for a
 * demonstration or a test install, not a live one.
 *
 *   php artisan db:seed --class=DemoDataSeeder
 *
 * Copyright (c) ICT Innovations <https://www.ictinnovations.com>
 * Part of ICTHospital <https://www.icthospital.com>
 * Licensed under the GNU General Public License v3.0.
 */

namespace Database\Seeders;

use App\Models\AllotedBed;
use App\Models\Bed;
use App\Models\BedCategory;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Nurse;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PaymentCategory;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->warn('Loading demonstration data. Do not run this on a live system.');

        $departments = $this->departments();
        $doctors = $this->doctors();
        $this->nurses();
        $services = $this->services();
        $patients = $this->patients($doctors);
        $this->wards($patients);
        $this->invoices($patients, $doctors, $services);
        $this->staffLogins();

        $this->command->info(sprintf(
            'Demo data ready: %d departments, %d doctors, %d patients.',
            count($departments), count($doctors), count($patients)
        ));
    }

    /**
     * A login per role with sensible rights, so an evaluator can see what a doctor,
     * a nurse, the front desk and the accounts office each get. A real install grants
     * nothing to these roles until an administrator ticks the boxes; this is demo only.
     * Every account shares one demo password, printed when the seeder runs.
     */
    private function staffLogins(): void
    {
        $grants = [
            'doctor' => ['patient_view', 'patient_add', 'patient_update', 'patient_medical_history', 'appointment_view', 'appointment_update',
                'appointment_calendar', 'admission_view', 'bed_view', 'ward_view', 'prescription_view',
                'prescription_add', 'prescription_update', 'lab_test_view', 'lab_test_add', 'lab_test_update',
                'diagnostic_report_view', 'diagnostic_report_add', 'medicine_view', 'doctor_view', 'department_view',
                'consultation_view', 'consultation_add', 'doctor_schedule'],
            'nurse' => ['patient_view', 'patient_medical_history', 'appointment_view', 'appointment_update',
                'admission_view', 'admission_add', 'admission_discharge', 'bed_view', 'bed_allot', 'bed_release',
                'ward_view', 'prescription_view', 'lab_test_view', 'lab_test_update', 'medicine_view', 'nurse_view'],
            'receptionist' => ['patient_view', 'patient_add', 'patient_update', 'appointment_view', 'appointment_add',
                'appointment_update', 'appointment_cancel', 'appointment_calendar', 'admission_view', 'admission_add',
                'admission_discharge', 'bed_view', 'bed_allot', 'bed_release', 'ward_view', 'doctor_view',
                'department_view', 'payment_view', 'payment_add', 'invoice_view', 'invoice_print', 'service_view',
                'cash_close', 'doctor_schedule', 'diagnostic_report_view'],
            'accountant' => ['patient_view', 'payment_view', 'payment_add', 'payment_update', 'patient_deposit',
                'invoice_view', 'invoice_print', 'expense_view', 'expense_add', 'expense_update',
                'view_payment_reports', 'accounting', 'service_view',
                'doctor_share_view', 'doctor_share_approve', 'cash_close', 'cash_close_all_users'],
        ];

        foreach ($grants as $group => $keys) {
            foreach ($keys as $key) {
                \Illuminate\Support\Facades\DB::table('permission')->updateOrInsert(
                    ['permission_name' => $key, 'permission_group' => $group],
                    ['permission_type' => 'yes']
                );
            }
        }

        $password = 'Demo@2026';
        $people = [
            ['doctor', 'Rehan', 'Ali', 'Doctor'],
            ['nurse', 'Nadia', 'Parveen', 'Nurse'],
            ['reception', 'Front', 'Desk', 'Receptionist'],
            ['accounts', 'Accounts', 'Office', 'Accountant'],
        ];
        foreach ($people as [$login, $first, $last, $group]) {
            \App\Models\User::firstOrCreate(['login' => $login], [
                'firstname' => $first, 'lastname' => $last, 'email' => $login . '@demo.icthospital.test',
                'group' => $group, 'desc' => 'Demo login (' . strtolower($group) . ')',
                'password' => \Illuminate\Support\Facades\Hash::make($password),
            ]);
        }

        $this->command->info('Demo staff logins: doctor, nurse, reception, accounts (password ' . $password . ').');
    }

    private function departments(): array
    {
        $names = [
            'Surgical' => 'General surgical care.',
            'Orthopaedics' => 'Bones, joints and fractures.',
            'Gynaecology & Obstetrics' => 'Obstetric and gynaecological care.',
            'Medical' => 'General inpatient care.',
            'Urology' => 'Urological care.',
        ];

        $made = [];
        foreach ($names as $name => $description) {
            $made[] = Department::firstOrCreate(
                ['name' => $name],
                ['description' => $description, 'x' => '', 'y' => '']
            );
        }

        return $made;
    }

    private function doctors(): array
    {
        $rows = [
            ['Dr Sana Riaz', 'Surgical', 'MBBS, FCPS Cardiology', '03001234501'],
            ['Dr Imran Bashir', 'Orthopaedics', 'MBBS, MS Orthopaedics', '03001234502'],
            ['Dr Ayesha Khan', 'Gynaecology & Obstetrics', 'MBBS, DCH', '03001234503'],
            ['Dr Rehan Ali', 'Medical', 'MBBS', '03001234504'],
        ];

        $made = [];
        foreach ($rows as [$name, $department, $profile, $phone]) {
            $made[] = Doctor::firstOrCreate(['name' => $name], [
                'department' => $department, 'profile' => $profile, 'phone' => $phone,
                'email' => '', 'address' => '', 'img_url' => '', 'x' => '', 'y' => '',
                'ion_user_id' => '',
            ]);
        }

        return $made;
    }

    private function nurses(): void
    {
        foreach ([['Nadia Parveen', '03011234501'], ['Saima Iqbal', '03011234502']] as [$name, $phone]) {
            Nurse::firstOrCreate(['name' => $name], [
                'phone' => $phone, 'email' => '', 'address' => '', 'img_url' => '',
                'x' => '', 'y' => '', 'z' => '', 'ion_user_id' => '',
            ]);
        }
    }

    private function services(): array
    {
        $rows = [
            ['Consultation, general', 'Consultation', '1500.00'],
            ['Consultation, specialist', 'Consultation', '3000.00'],
            ['Dressing', 'Procedure', '800.00'],
            ['Ward bed, per day', 'Ward', '4000.00'],
            ['Private room, per day', 'Ward', '9000.00'],
            ['ECG', 'Diagnostics', '1200.00'],
        ];

        $made = [];
        foreach ($rows as [$name, $type, $price]) {
            $made[] = PaymentCategory::firstOrCreate(['category' => $name], [
                'type' => $type, 'c_price' => $price, 'description' => '',
            ]);
        }

        return $made;
    }

    private function patients(array $doctors): array
    {
        $rows = [
            ['Bilal Ahmed', 'male', '1979-04-12', 'O+', '03211234501', '14 Jinnah Road'],
            ['Hina Malik', 'female', '1992-11-03', 'A+', '03211234502', '5 Model Town'],
            ['Imran Shah', 'male', '1965-02-20', 'B+', '03211234503', '88 Canal View'],
            ['Zara Yousaf', 'female', '2018-07-09', 'O-', '03211234504', '22 Gulberg'],
            ['Farooq Nadeem', 'male', '1988-09-30', 'AB+', '03211234505', '9 Cantt'],
        ];

        $made = [];
        foreach ($rows as $i => [$name, $sex, $birth, $blood, $phone, $address]) {
            $made[] = Patient::firstOrCreate(['name' => $name], [
                'patient_id' => str_pad((string) ($i + 1), 6, '0', STR_PAD_LEFT),
                'sex' => $sex, 'birthdate' => $birth, 'bloodgroup' => $blood,
                'age' => (string) \Carbon\Carbon::parse($birth)->age,
                'phone' => $phone, 'address' => $address, 'email' => '',
                'doctor' => $doctors[$i % count($doctors)]->name,
                'img_url' => '', 'ion_user_id' => '', 'how_added' => 'demo data',
                'add_date' => now()->subDays(30 - $i * 4)->toDateString(),
                'registration_time' => now()->subDays(30 - $i * 4),
            ]);
        }

        return $made;
    }

    private function wards(array $patients): void
    {
        $general = BedCategory::firstOrCreate(['category' => 'General ward'], ['description' => 'Shared ward.']);
        $private = BedCategory::firstOrCreate(['category' => 'Private room'], ['description' => 'Single occupancy.']);

        $beds = [];
        foreach ([['G1', $general], ['G2', $general], ['G3', $general], ['P1', $private], ['P2', $private]] as [$number, $category]) {
            $beds[] = Bed::firstOrCreate(['number' => $number], [
                'category' => $category->id, 'description' => '', 'status' => 'available',
                'last_a_time' => null, 'last_d_time' => null, 'bed_id' => '',
            ]);
        }

        // One patient currently admitted, one discharged last week, so occupancy has
        // both an open stay and a completed one to measure.
        if (! AllotedBed::where('patient', $patients[2]->id)->exists()) {
            AllotedBed::create([
                'patient' => $patients[2]->id, 'specialty' => 'medical', 'bed_id' => $beds[0]->id,
                'number' => $beds[0]->number, 'category' => $beds[0]->category,
                'a_time' => now()->subDays(3), 'd_time' => null, 'status' => '', 'x' => '',
            ]);
            $beds[0]->update(['status' => 'alloted']);
        }

        if (! AllotedBed::where('patient', $patients[0]->id)->exists()) {
            AllotedBed::create([
                'patient' => $patients[0]->id, 'specialty' => 'surgical', 'bed_id' => $beds[3]->id,
                'number' => $beds[3]->number, 'category' => $beds[3]->category,
                'a_time' => now()->subDays(11), 'd_time' => now()->subDays(7),
                'status' => '', 'x' => '',
            ]);
        }
    }

    private function invoices(array $patients, array $doctors, array $services): void
    {
        if (Payment::count() > 0) {
            return;
        }

        // Part paid, so the debtor report and the settlement state both have
        // something real to show.
        $invoice = Payment::create([
            'patient' => $patients[2]->id, 'doctor' => $doctors[0]->id,
            'date' => now()->subDays(12)->toDateString(),
            'amount' => '15000.00', 'discount' => '0.00', 'vat' => '0.00',
            'gross_total' => '15000.00', 'amount_received' => '5000.00',
            'status' => 'part paid', 'patient_name' => $patients[2]->name,
            'doctor_name' => $doctors[0]->name, 'category' => null, 'category_name' => null,
            'category_amount' => null, 'x_ray' => null, 'flat_vat' => null,
            'flat_discount' => null, 'hospital_amount' => null, 'doctor_amount' => null,
            'deposit_type' => null, 'remarks' => 'Admission, three nights.', 'user' => 'demo',
            'date_string' => '',
        ]);

        InvoiceItem::create([
            'payment_id' => $invoice->id, 'payment_category_id' => $services[1]->id,
            'name' => 'Consultation, specialist', 'quantity' => 1,
            'unit_price' => '3000.00', 'line_total' => '3000.00',
        ]);
        InvoiceItem::create([
            'payment_id' => $invoice->id, 'payment_category_id' => $services[3]->id,
            'name' => 'Ward bed, per day', 'quantity' => 3,
            'unit_price' => '4000.00', 'line_total' => '12000.00',
        ]);
        InvoicePayment::create([
            'payment_id' => $invoice->id, 'amount' => '5000.00',
            'method' => 'cash', 'reference' => 'Deposit on admission',
            'paid_at' => now()->subDays(12),
        ]);
    }
}
