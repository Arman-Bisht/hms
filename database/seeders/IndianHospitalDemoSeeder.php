<?php
/**
 * City Care Multi-Speciality Hospital — realistic 25-bed Indian hospital demo dataset.
 *
 * Idempotent on repeat runs for core entities. Replaces the insecure default admin
 * password (123456) and configures strict least-privilege RBAC across 5 demo roles.
 *
 *   php artisan db:seed --class=IndianHospitalDemoSeeder
 */

namespace Database\Seeders;

use App\Models\Accountant;
use App\Models\AllotedBed;
use App\Models\Bed;
use App\Models\BedCategory;
use App\Models\Consultation;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Institute;
use App\Models\Lab;
use App\Models\Medicine;
use App\Models\Nurse;
use App\Models\Patient;
use App\Models\PatientType;
use App\Models\Payment;
use App\Models\PaymentCategory;
use App\Models\Receptionist;
use App\Models\ServicePrice;
use App\Models\SharePolicy;
use App\Models\ShareRule;
use App\Models\User;
use App\Support\Billing;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class IndianHospitalDemoSeeder extends Seeder
{
    public const DEMO_ACCOUNTS = [
        ['login' => 'admin',     'first' => 'Vikram',  'last' => 'Mehta',  'group' => 'Admin',        'password' => 'CityCare#Adm26!'],
        ['login' => 'reception', 'first' => 'Neha',    'last' => 'Kapoor', 'group' => 'Receptionist', 'password' => 'CityCare#Rec26!'],
        ['login' => 'doctor',    'first' => 'Rajesh',  'last' => 'Sharma', 'group' => 'Doctor',       'password' => 'CityCare#Doc26!'],
        ['login' => 'nurse',     'first' => 'Anjali',  'last' => 'Menon',  'group' => 'Nurse',        'password' => 'CityCare#Nur26!'],
        ['login' => 'billing',   'first' => 'Suresh',  'last' => 'Nair',   'group' => 'Accountant',   'password' => 'CityCare#Bil26!'],
    ];

    public function run(): void
    {
        $this->command->warn('Seeding Indian 24-bed private hospital demo dataset...');

        $this->institute();
        $accounts = $this->rolesAndPermissions();
        $departments = $this->departments();
        $doctors = $this->doctors($accounts['doctor']);
        $this->staff($accounts['nurse'], $accounts['reception'], $accounts['billing']);
        $services = $this->servicesAndPricing();
        $this->sharePolicy($doctors);
        $patients = $this->patients($doctors);
        $beds = $this->wardsAndBeds();
        $this->admissions($patients, $beds);
        $this->billsAndPayments($patients, $doctors, $services, $accounts['reception'], $accounts['billing']);

        $this->command->info(sprintf(
            'Indian hospital demo ready: %d departments, %d doctors, %d beds across 4 wards, %d patients.',
            count($departments),
            count($doctors),
            count($beds),
            count($patients)
        ));
    }

    private function institute(): void
    {
        $payload = [
            'name' => config('hospital.name', 'City Care Multi-Speciality Hospital (25 Beds)'),
            'establish' => '2016',
            'email' => config('hospital.email', 'desk@citycarehospital.in'),
            'web' => config('hospital.web', 'https://citycarehospital.in'),
            'phoneNo' => substr((string) config('hospital.phone', '080-41234500'), 0, 15),
            'address' => config('hospital.address', '14 MG Road, Indiranagar, Bengaluru 560038'),
        ];

        DB::table('institute')->delete();
        Institute::create($payload);
    }

    private function rolesAndPermissions(): array
    {
        $allKeys = array_map(
            fn (string $label) => str_replace(' ', '_', strtolower($label)),
            config('hospital_permissions.permissions', [])
        );

        $grants = [
            'admin' => $allKeys,
            'receptionist' => [
                'patient_view', 'patient_add', 'patient_update',
                'admission_view', 'admission_add', 'bed_view', 'ward_view', 'doctor_view',
                'payment_add', 'invoice_view', 'service_view', 'cash_close',
            ],
            'doctor' => [
                'patient_view', 'admission_view', 'bed_view', 'ward_view', 'doctor_view',
            ],
            'nurse' => [
                'patient_view', 'admission_view', 'admission_add', 'admission_discharge',
                'bed_view', 'ward_view',
            ],
            'accountant' => [
                'patient_view', 'payment_add', 'payment_update', 'invoice_view', 'view_payment_reports',
                'service_view', 'doctor_share_view', 'doctor_share_approve', 'cash_close', 'cash_close_all_users',
            ],
        ];

        foreach (array_keys(config('hospital_permissions.groups', [])) as $group) {
            $allowed = array_flip($grants[$group] ?? []);
            foreach ($allKeys as $key) {
                DB::table('permission')->updateOrInsert(
                    ['permission_name' => $key, 'permission_group' => $group],
                    ['permission_type' => isset($allowed[$key]) ? 'yes' : 'no']
                );
            }
        }

        $users = [];
        foreach (self::DEMO_ACCOUNTS as $acct) {
            $user = User::updateOrCreate(
                ['login' => $acct['login']],
                [
                    'firstname' => $acct['first'],
                    'lastname' => $acct['last'],
                    'email' => $acct['login'] . '@citycarehospital.in',
                    'group' => $acct['group'],
                    'desc' => 'Indian hospital demo account (' . $acct['group'] . ')',
                    'password' => Hash::make($acct['password']),
                ]
            );
            $users[$acct['login']] = $user;
        }

        return $users;
    }

    private function departments(): array
    {
        $rows = [
            'Medical' => 'Internal medicine, fever clinic and chronic care.',
            'Gynaecology & Obstetrics' => 'Obstetrics, antenatal care and women’s health.',
            'Orthopaedics' => 'Trauma, fractures, spine and joint care.',
            'Urology' => 'Urinary tract and urological procedures.',
            'Surgical' => 'General and laparoscopic surgical procedures.',
        ];

        $out = [];
        foreach ($rows as $name => $desc) {
            $out[$name] = Department::firstOrCreate(['name' => $name], ['description' => $desc, 'x' => '', 'y' => '']);
        }

        return $out;
    }

    private function doctors(User $doctorUser): array
    {
        $rows = [
            ['Dr. Rajesh Sharma',    'Medical', 'MBBS, MD (General Medicine)', '+91 98450 11001', 'rajesh.sharma@citycarehospital.in', (string) $doctorUser->id],
            ['Dr. Priya Nair',       'Gynaecology & Obstetrics',      'MBBS, MS (OBG)',              '+91 98450 11002', 'priya.nair@citycarehospital.in',    ''],
            ['Dr. Vikram Deshmukh',  'Orthopaedics',     'MBBS, MS (Orthopaedics)',     '+91 98450 11003', 'vikram.deshmukh@citycarehospital.in', ''],
            ['Dr. Ananya Kulkarni',  'Urology',      'MBBS, MCh (Urology)',      '+91 98450 11004', 'ananya.kulkarni@citycarehospital.in', ''],
            ['Dr. Suresh Iyer',      'Surgical',          'MBBS, MS (General Surgery)',  '+91 98450 11005', 'suresh.iyer@citycarehospital.in',   ''],
        ];

        $out = [];
        foreach ($rows as [$name, $dept, $profile, $phone, $email, $ionId]) {
            $doc = Doctor::firstOrCreate(
                ['name' => $name],
                [
                    'department' => $dept,
                    'profile' => $profile,
                    'phone' => $phone,
                    'email' => $email,
                    'address' => 'Bengaluru',
                    'img_url' => '',
                    'x' => '',
                    'y' => '',
                    'ion_user_id' => $ionId,
                ]
            );
            if ($ionId !== '' && (string) $doc->ion_user_id !== $ionId) {
                $doc->update(['ion_user_id' => $ionId]);
            }
            $out[] = $doc;
        }

        return $out;
    }

    private function staff(User $nurseUser, User $receptionUser, User $billingUser): void
    {
        Nurse::firstOrCreate(['name' => 'Anjali Menon'], [
            'phone' => '+91 98450 22001', 'email' => 'nurse@citycarehospital.in', 'address' => 'Indiranagar, Bengaluru',
            'img_url' => '', 'x' => '', 'y' => '', 'z' => '', 'ion_user_id' => (string) $nurseUser->id,
        ]);
        Nurse::firstOrCreate(['name' => 'Rekha Hegde'], [
            'phone' => '+91 98450 22002', 'email' => 'rekha.hegde@citycarehospital.in', 'address' => 'Halasuru, Bengaluru',
            'img_url' => '', 'x' => '', 'y' => '', 'z' => '', 'ion_user_id' => '',
        ]);
        Receptionist::firstOrCreate(['name' => 'Neha Kapoor'], [
            'phone' => '+91 98450 22003', 'email' => 'reception@citycarehospital.in', 'address' => 'Domlur, Bengaluru',
            'img_url' => '', 'x' => '', 'ion_user_id' => (string) $receptionUser->id,
        ]);
        Accountant::firstOrCreate(['name' => 'Suresh Nair'], [
            'phone' => '+91 98450 22004', 'email' => 'billing@citycarehospital.in', 'address' => 'Koramangala, Bengaluru',
            'img_url' => '', 'x' => '', 'ion_user_id' => (string) $billingUser->id,
        ]);
    }

    private function servicesAndPricing(): array
    {
        $catalog = [
            'opd_med'    => ['OPD Consultation - General Medicine', 'Medical', 'Consultation', 'consultation', '400.00'],
            'opd_gyn'    => ['OPD Consultation - Gynaecology',      'Gynaecology & Obstetrics',      'Consultation', 'consultation', '600.00'],
            'opd_ortho'  => ['OPD Consultation - Orthopaedics',     'Orthopaedics',     'Consultation', 'consultation', '700.00'],
            'opd_uro'   => ['OPD Consultation - Urology',      'Urology',      'Consultation', 'consultation', '300.00'],
            'opd_surg'   => ['OPD Consultation - Surgery',          'Surgical',          'Consultation', 'consultation', '650.00'],
            'opd_follow' => ['OPD Follow-up Consultation',          'Medical', 'Consultation', 'consultation', '250.00'],
            'ward_gw'    => ['General Ward Bed (per day)',          'IPD',              'Ward',         'room',         '800.00'],
            'ward_sp'    => ['Semi-Private Bed (per day)',          'IPD',              'Ward',         'room',         '1800.00'],
            'ward_pv'    => ['Private Room (per day)',              'IPD',              'Ward',         'room',         '3500.00'],
            'ward_icu'   => ['ICU Bed & Monitoring (per day)',      'IPD',              'Ward',         'room',         '6500.00'],
            'cbc'        => ['Complete Blood Count (CBC)',          'Laboratory',       'Diagnostics',  'lab',          '350.00'],
            'ecg'        => ['12-Lead ECG',                         'Medical',          'Diagnostics',  'procedure',    '450.00'],
            'xray'       => ['X-Ray Chest PA',                      'Radiology',        'Diagnostics',  'radiology',    '600.00'],
            'usg'        => ['Ultrasound Abdomen & Pelvis',         'Radiology',        'Diagnostics',  'radiology',    '1400.00'],
            'dressing'   => ['Wound Dressing & Minor Procedure',    'Surgical',          'Procedure',    'procedure',    '500.00'],
            'nursing'    => ['IPD Nursing & IV Charges (per day)',  'IPD',              'Procedure',    'procedure',    '450.00'],
        ];

        $services = [];
        foreach ($catalog as $key => [$name, $dept, $type, $kind, $price]) {
            $services[$key] = PaymentCategory::firstOrCreate(
                ['category' => $name],
                ['department' => $dept, 'type' => $type, 'service_kind' => $kind, 'c_price' => $price, 'description' => '']
            );
        }

        // Patient types & TPA/PM-JAY rates.
        $star = PatientType::firstOrCreate(['name' => 'Star Health TPA'], ['kind' => 'panel', 'company' => 'Star Health & Allied Insurance', 'active' => true]);
        $pmjay = PatientType::firstOrCreate(['name' => 'Ayushman Bharat (PM-JAY)'], ['kind' => 'panel', 'company' => 'National Health Authority', 'active' => true]);
        PatientType::firstOrCreate(['name' => 'Concessional / Charity'], ['kind' => 'charity', 'active' => true]);

        foreach ([
            [$services['ward_sp'], 2000, 2200],
            [$services['ward_pv'], 3800, 4000],
            [$services['xray'], 700, 800],
            [$services['usg'], 1500, 1700],
        ] as [$svc, $opd, $ipd]) {
            ServicePrice::updateOrCreate(
                ['payment_category_id' => $svc->id, 'patient_type_id' => $star->id],
                ['opd_price' => $opd, 'ipd_price' => $ipd]
            );
        }
        foreach ([
            [$services['ward_gw'], 600, 600],
            [$services['ward_icu'], 5000, 5000],
        ] as [$svc, $opd, $ipd]) {
            ServicePrice::updateOrCreate(
                ['payment_category_id' => $svc->id, 'patient_type_id' => $pmjay->id],
                ['opd_price' => $opd, 'ipd_price' => $ipd]
            );
        }

        return $services;
    }

    private function sharePolicy(array $doctors): void
    {
        $policy = SharePolicy::firstOrCreate(
            ['name' => 'Indian Consultant Share (70% OPD / 50% IPD)'],
            ['notes' => '70% on OPD consultations, 50% on procedures/IPD', 'active' => true]
        );
        if (ShareRule::where('share_policy_id', $policy->id)->count() === 0) {
            ShareRule::create(['share_policy_id' => $policy->id, 'doctor_percent' => 50, 'referral_percent' => 10]);
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'Medical', 'doctor_percent' => 70, 'referral_percent' => 0]);
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'Gynaecology & Obstetrics', 'doctor_percent' => 70, 'referral_percent' => 0]);
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'Orthopaedics', 'doctor_percent' => 70, 'referral_percent' => 0]);
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'Urology', 'doctor_percent' => 70, 'referral_percent' => 0]);
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'Surgical', 'doctor_percent' => 70, 'referral_percent' => 0]);
        }

        Doctor::whereIn('id', collect($doctors)->pluck('id'))->update(['share_policy_id' => $policy->id]);
    }

    private function patients(array $doctors): array
    {
        $generalId = PatientType::defaultId();
        $starId = PatientType::where('name', 'Star Health TPA')->value('id') ?: $generalId;
        $pmjayId = PatientType::where('name', 'Ayushman Bharat (PM-JAY)')->value('id') ?: $generalId;

        $rows = [
            ['Ramesh Verma',        'male',   '1974-05-18', 'B+',  '+91 98451 10001', '12 Indiranagar 2nd Stage',   'Bengaluru', '4512-7890-1001', $generalId],
            ['Sunita Devi',         'female', '1986-09-12', 'O+',  '+91 98451 10002', '48 Koramangala 4th Block',   'Bengaluru', '4512-7890-1002', $starId],
            ['Arjun Reddy',         'male',   '1990-01-25', 'A+',  '+91 98451 10003', '77 HSR Layout Sector 2',     'Bengaluru', '4512-7890-1003', $generalId],
            ['Kavita Joshi',        'female', '1993-07-03', 'AB+', '+91 98451 10004', '19 Malleshwaram 8th Cross',  'Bengaluru', '4512-7890-1004', $starId],
            ['Mohammed Irfan',      'male',   '1968-11-19', 'O-',  '+91 98451 10005', '34 Shivajinagar Main Rd',    'Bengaluru', '4512-7890-1005', $pmjayId],
            ['Lakshmi Menon',       'female', '1981-03-22', 'B-',  '+91 98451 10006', '9 Jayanagar 3rd Block',      'Bengaluru', '4512-7890-1006', $generalId],
            ['Aarav Patel',         'male',   '2019-08-14', 'A+',  '+91 98451 10007', '61 Whitefield ITPL Rd',      'Bengaluru', '4512-7890-1007', $generalId],
            ['Meera Krishnan',      'female', '1996-12-09', 'O+',  '+91 98451 10008', '23 JP Nagar Phase 5',        'Bengaluru', '4512-7890-1008', $generalId],
            ['Harish Gowda',        'male',   '1959-04-28', 'B+',  '+91 98451 10009', '88 Vijayanagar',             'Mysuru',    '4512-7890-1009', $pmjayId],
            ['Pooja Malhotra',      'female', '1989-10-06', 'A-',  '+91 98451 10010', '5 Ulsoor Lake Rd',           'Bengaluru', '4512-7890-1010', $starId],
            ['Nikhil Chatterjee',   'male',   '1977-02-15', 'O+',  '+91 98451 10011', '142 BTM Layout Stage 2',     'Bengaluru', '4512-7890-1011', $generalId],
            ['Deepak Nair',         'male',   '1984-06-30', 'AB-', '+91 98451 10012', '17 Marathahalli Ring Rd',    'Bengaluru', '4512-7890-1012', $generalId],
            ['Asha Kumari',         'female', '1991-08-21', 'B+',  '+91 98451 10013', '31 Yelahanka New Town',      'Bengaluru', '4512-7890-1013', $generalId],
            ['Karthik Subramanian', 'male',   '1963-12-02', 'A+',  '+91 98451 10014', '44 Rajajinagar 1st Block',   'Bengaluru', '4512-7890-1014', $starId],
        ];

        $out = [];
        foreach ($rows as $i => [$name, $sex, $birth, $blood, $phone, $address, $city, $aadhaar, $typeId]) {
            $mrn = 'CC-' . str_pad((string) ($i + 1001), 4, '0', STR_PAD_LEFT);
            $out[] = Patient::firstOrCreate(
                ['name' => $name],
                [
                    'patient_id' => $mrn,
                    'sex' => $sex,
                    'birthdate' => $birth,
                    'bloodgroup' => $blood,
                    'age' => (string) Carbon::parse($birth)->age,
                    'phone' => $phone,
                    'address' => $address,
                    'city' => $city,
                    'cnic' => $aadhaar,
                    'patient_type_id' => $typeId,
                    'email' => '',
                    'doctor' => $doctors[$i % count($doctors)]->name,
                    'img_url' => '',
                    'ion_user_id' => '',
                    'how_added' => 'front desk',
                    'add_date' => now()->subDays(25 - $i)->toDateString(),
                    'registration_time' => now()->subDays(25 - $i),
                ]
            );
        }

        return $out;
    }

    private function wardsAndBeds(): array
    {
        $wards = [
            ['General Ward', '₹800/day · Shared ward (10 beds)',     'GW',  10],
            ['Semi-Private', '₹1,800/day · Twin-sharing room (6 beds)', 'SP', 6],
            ['Private Room', '₹3,500/day · Single AC room (4 beds)', 'PV',  4],
            ['ICU',          '₹6,500/day · Intensive Care Unit (4 beds)', 'ICU', 4],
        ];

        $beds = [];
        foreach ($wards as [$wardName, $desc, $prefix, $count]) {
            $cat = BedCategory::firstOrCreate(['category' => $wardName], ['description' => $desc]);
            for ($n = 1; $n <= $count; $n++) {
                $num = sprintf('%s-%02d', $prefix, $n);
                $beds[$num] = Bed::firstOrCreate(
                    ['category' => $cat->id, 'number' => $num],
                    ['description' => $wardName, 'status' => 'free', 'last_a_time' => null, 'last_d_time' => null, 'bed_id' => '']
                );
            }
        }

        return $beds;
    }

    private function admissions(array $patients, array $beds): void
    {
        // 6 currently admitted patients across all 4 wards + 1 past discharged stay.
        $active = [
            [8,  'GW-01',  4, 'medical', 'Acute COPD exacerbation, on nebulization'],
            [9,  'GW-02',  2, 'surgical', 'Post-op appendectomy recovery'],
            [10, 'SP-01',  3, 'medical', 'Dengue fever with thrombocytopenia monitoring'],
            [11, 'SP-02',  1, 'orthopaedics', 'Tibia fracture ORIF post-operative care'],
            [12, 'PV-01',  2, 'gynaecology-obstetrics', 'Normal vaginal delivery observation'],
            [13, 'ICU-01', 3, 'urology', 'Observation after a urological procedure'],
        ];

        foreach ($active as [$pIdx, $bedNum, $daysAgo, $specialty, $note]) {
            $patient = $patients[$pIdx];
            $bed = $beds[$bedNum];
            if (! AllotedBed::occupied()->where('bed_id', $bed->id)->exists()
                && ! AllotedBed::occupied()->where('patient', $patient->id)->exists()) {
                $admitAt = now()->subDays($daysAgo)->setTime(11, 30);
                AllotedBed::create([
                    'patient' => $patient->id,
                    'specialty' => $specialty,
                    'bed_id' => $bed->id,
                    'number' => $bed->number,
                    'category' => $bed->category,
                    'a_time' => $admitAt->toDateTimeString(),
                    'd_time' => null,
                    'status' => 'admitted',
                    'x' => $note,
                ]);
                $bed->update(['status' => 'occupied', 'last_a_time' => $admitAt->toDateTimeString()]);
            }
        }

        // One discharged stay for occupancy length-of-stay metrics.
        if (AllotedBed::whereNotNull('d_time')->count() === 0) {
            $bed = $beds['PV-04'];
            AllotedBed::create([
                'patient' => $patients[0]->id,
                'specialty' => 'medical',
                'bed_id' => $bed->id,
                'number' => $bed->number,
                'category' => $bed->category,
                'a_time' => now()->subDays(12)->toDateTimeString(),
                'd_time' => now()->subDays(9)->toDateTimeString(),
                'status' => 'discharged',
                'x' => '',
            ]);
        }
    }

    private function billsAndPayments(array $patients, array $doctors, array $services, User $reception, User $billing): void
    {
        // Do not duplicate the sample inpatient bills.
        if (Payment::where('care_setting', 'ipd')->exists()) {
            return;
        }

        // 1) Part-paid IPD General Ward + Lab + Nursing bill (Cash + UPI part payments, balance open for settlement demo).
        $ipd1 = Billing::raise($patients[8], $doctors[0]->id, [
            ['service' => $services['ward_gw'], 'quantity' => 4],
            ['service' => $services['nursing'], 'quantity' => 4],
            ['service' => $services['cbc'],     'quantity' => 1],
            ['service' => $services['xray'],    'quantity' => 1],
        ], 'ipd', 'General Ward admission (4 days)');
        $ipd1->update(['user' => (string) $billing->id]);
        $ipd1->payments()->create([
            'amount' => '2000.00', 'method' => 'Cash', 'reference' => 'Admission deposit',
            'paid_at' => now()->subDays(3)->toDateTimeString(), 'received_by' => $reception->id,
        ]);
        $ipd1->payments()->create([
            'amount' => '1500.00', 'method' => 'UPI', 'reference' => 'UPI-GPay-7712',
            'paid_at' => now()->subDay()->toDateTimeString(), 'received_by' => $billing->id,
        ]);
        $ipd1->update(['amount_received' => '3500.00', 'status' => 'part paid']);

        // 2) Part-paid ICU / Insurance TPA bill (ICU 3 days + ECG + USG, Insurance/TPA advance paid).
        $ipd2 = Billing::raise($patients[13], $doctors[4]->id, [
            ['service' => $services['ward_icu'], 'quantity' => 3],
            ['service' => $services['ecg'],      'quantity' => 2],
            ['service' => $services['usg'],      'quantity' => 1],
        ], 'ipd', 'ICU stay — Star Health TPA pre-auth #SH-88412');
        $ipd2->update(['user' => (string) $billing->id]);
        $ipd2->payments()->create([
            'amount' => '10000.00', 'method' => 'Insurance/TPA', 'reference' => 'TPA-AUTH-88412',
            'paid_at' => now()->subDay()->toDateTimeString(), 'received_by' => $billing->id,
        ]);
        $ipd2->update(['amount_received' => '10000.00', 'status' => 'part paid']);

        // 3) Settled Private Room IPD bill (paid via Card).
        $ipd3 = Billing::raise($patients[12], $doctors[1]->id, [
            ['service' => $services['ward_pv'], 'quantity' => 2],
            ['service' => $services['nursing'], 'quantity' => 2],
        ], 'ipd', 'Private Room stay (2 days)');
        $ipd3->update(['user' => (string) $billing->id]);
        $ipd3->payments()->create([
            'amount' => $ipd3->gross_total, 'method' => 'Card', 'reference' => 'HDFC-POS-9910',
            'paid_at' => now()->toDateTimeString(), 'received_by' => $billing->id,
        ]);
        $ipd3->update(['amount_received' => $ipd3->gross_total, 'status' => 'paid']);

        // 4) Settled Semi-Private + Surgical dressing bill (paid via UPI).
        $ipd4 = Billing::raise($patients[11], $doctors[2]->id, [
            ['service' => $services['ward_sp'],  'quantity' => 1],
            ['service' => $services['dressing'], 'quantity' => 2],
            ['service' => $services['xray'],     'quantity' => 1],
        ], 'ipd', 'Ortho Semi-Private stay & dressing');
        $ipd4->update(['user' => (string) $billing->id]);
        $ipd4->payments()->create([
            'amount' => $ipd4->gross_total, 'method' => 'UPI', 'reference' => 'UPI-PhonePe-5521',
            'paid_at' => now()->toDateTimeString(), 'received_by' => $reception->id,
        ]);
        $ipd4->update(['amount_received' => $ipd4->gross_total, 'status' => 'paid']);
    }
}
