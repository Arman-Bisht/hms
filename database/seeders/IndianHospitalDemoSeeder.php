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
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\BedCategory;
use App\Models\Consultation;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorSlot;
use App\Models\Institute;
use App\Models\Lab;
use App\Models\LabCategory;
use App\Models\LabTest;
use App\Models\MedicalHistory;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Nurse;
use App\Models\Patient;
use App\Models\PatientType;
use App\Models\Payment;
use App\Models\PaymentCategory;
use App\Models\Prescription;
use App\Models\PrescriptionMedicine;
use App\Models\RadiologyExam;
use App\Models\RadiologyOrder;
use App\Models\Receptionist;
use App\Models\ServicePrice;
use App\Models\SharePolicy;
use App\Models\ShareRule;
use App\Models\User;
use App\Models\VisitFee;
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
        $services = $this->servicesAndPricing($doctors);
        $this->sharePolicy($doctors);
        $patients = $this->patients($doctors);
        $this->medicalHistory($patients);
        $beds = $this->wardsAndBeds();
        $this->admissions($patients, $beds);
        $medicines = $this->medicines();
        $this->opdQueueAndClinical($patients, $doctors, $services, $medicines, $accounts['reception']);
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
                'appointment_view', 'appointment_add', 'appointment_update', 'appointment_cancel', 'appointment_calendar',
                'admission_view', 'admission_add',
                'bed_view', 'ward_view',
                'doctor_view', 'department_view', 'doctor_schedule',
                'payment_view', 'payment_add', 'invoice_view', 'invoice_print', 'service_view', 'cash_close',
            ],
            'doctor' => [
                'patient_view', 'patient_medical_history',
                'appointment_view', 'appointment_update', 'appointment_calendar',
                'admission_view', 'bed_view', 'ward_view',
                'prescription_view', 'prescription_add', 'prescription_update',
                'lab_test_view', 'lab_test_add', 'diagnostic_report_view', 'diagnostic_report_add',
                'medicine_view', 'doctor_view', 'department_view', 'doctor_schedule',
                'consultation_view', 'consultation_add',
            ],
            'nurse' => [
                'patient_view', 'patient_medical_history',
                'appointment_view', 'appointment_update',
                'admission_view', 'admission_add', 'admission_discharge',
                'bed_view', 'bed_allot', 'bed_release', 'ward_view',
                'prescription_view', 'lab_test_view', 'lab_test_update', 'diagnostic_report_view',
                'medicine_view', 'nurse_view',
            ],
            'accountant' => [
                'patient_view',
                'payment_view', 'payment_add', 'payment_update', 'patient_deposit',
                'invoice_view', 'invoice_print',
                'expense_view', 'expense_add', 'expense_update',
                'view_payment_reports', 'accounting', 'service_view',
                'doctor_share_view', 'doctor_share_approve', 'cash_close', 'cash_close_all_users',
            ],
        ];

        // Enforce strict least-privilege for all 5 demo roles (and leave pharmacist/laboratorist locked down).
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
            'General Medicine' => 'Internal medicine, fever clinic and chronic care.',
            'Gynaecology' => 'Obstetrics, antenatal care and women’s health.',
            'Orthopaedics' => 'Trauma, fractures, spine and joint care.',
            'Paediatrics' => 'Newborn, child health and immunizations.',
            'Surgery' => 'General and laparoscopic surgical procedures.',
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
            ['Dr. Rajesh Sharma',    'General Medicine', 'MBBS, MD (General Medicine)', '+91 98450 11001', 'rajesh.sharma@citycarehospital.in', (string) $doctorUser->id],
            ['Dr. Priya Nair',       'Gynaecology',      'MBBS, MS (OBG)',              '+91 98450 11002', 'priya.nair@citycarehospital.in',    ''],
            ['Dr. Vikram Deshmukh',  'Orthopaedics',     'MBBS, MS (Orthopaedics)',     '+91 98450 11003', 'vikram.deshmukh@citycarehospital.in', ''],
            ['Dr. Ananya Kulkarni',  'Paediatrics',      'MBBS, MD (Paediatrics)',      '+91 98450 11004', 'ananya.kulkarni@citycarehospital.in', ''],
            ['Dr. Suresh Iyer',      'Surgery',          'MBBS, MS (General Surgery)',  '+91 98450 11005', 'suresh.iyer@citycarehospital.in',   ''],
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

    private function servicesAndPricing(array $doctors): array
    {
        $catalog = [
            'opd_med'    => ['OPD Consultation - General Medicine', 'General Medicine', 'Consultation', 'consultation', '400.00'],
            'opd_gyn'    => ['OPD Consultation - Gynaecology',      'Gynaecology',      'Consultation', 'consultation', '600.00'],
            'opd_ortho'  => ['OPD Consultation - Orthopaedics',     'Orthopaedics',     'Consultation', 'consultation', '700.00'],
            'opd_paed'   => ['OPD Consultation - Paediatrics',      'Paediatrics',      'Consultation', 'consultation', '300.00'],
            'opd_surg'   => ['OPD Consultation - Surgery',          'Surgery',          'Consultation', 'consultation', '650.00'],
            'opd_follow' => ['OPD Follow-up Consultation',          'General Medicine', 'Consultation', 'consultation', '250.00'],
            'ward_gw'    => ['General Ward Bed (per day)',          'IPD',              'Ward',         'room',         '800.00'],
            'ward_sp'    => ['Semi-Private Bed (per day)',          'IPD',              'Ward',         'room',         '1800.00'],
            'ward_pv'    => ['Private Room (per day)',              'IPD',              'Ward',         'room',         '3500.00'],
            'ward_icu'   => ['ICU Bed & Monitoring (per day)',      'IPD',              'Ward',         'room',         '6500.00'],
            'cbc'        => ['Complete Blood Count (CBC)',          'Laboratory',       'Diagnostics',  'lab',          '350.00'],
            'ecg'        => ['12-Lead ECG',                         'Cardiology',       'Diagnostics',  'procedure',    '450.00'],
            'xray'       => ['X-Ray Chest PA',                      'Radiology',        'Diagnostics',  'radiology',    '600.00'],
            'usg'        => ['Ultrasound Abdomen & Pelvis',         'Radiology',        'Diagnostics',  'radiology',    '1400.00'],
            'dressing'   => ['Wound Dressing & Minor Procedure',    'Surgery',          'Procedure',    'procedure',    '500.00'],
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

        // Per-doctor OPD fees (₹300 - ₹700) + default follow-up.
        $docFees = [
            [$doctors[0]->id, $services['opd_med']->id,   400.00],
            [$doctors[1]->id, $services['opd_gyn']->id,   600.00],
            [$doctors[2]->id, $services['opd_ortho']->id, 700.00],
            [$doctors[3]->id, $services['opd_paed']->id,  300.00],
            [$doctors[4]->id, $services['opd_surg']->id,  650.00],
        ];
        foreach ($docFees as [$docId, $svcId, $fee]) {
            if (! VisitFee::where('doctor_id', $docId)->where('visit_type', 'first')->exists()) {
                VisitFee::create([
                    'doctor_id' => $docId, 'visit_type' => 'first', 'shift' => 'any',
                    'payment_category_id' => $svcId, 'fee' => $fee, 'active' => true,
                ]);
            }
        }
        if (! VisitFee::whereNull('doctor_id')->where('visit_type', 'first')->exists()) {
            VisitFee::create(['doctor_id' => null, 'visit_type' => 'first', 'shift' => 'any', 'payment_category_id' => $services['opd_med']->id, 'fee' => 400.00, 'active' => true]);
        }
        if (! VisitFee::whereNull('doctor_id')->where('visit_type', 'follow_up')->exists()) {
            VisitFee::create(['doctor_id' => null, 'visit_type' => 'follow_up', 'shift' => 'any', 'payment_category_id' => $services['opd_follow']->id, 'fee' => 250.00, 'active' => true]);
        }

        // Weekly slots Mon-Sat for all 5 doctors.
        foreach ($doctors as $doc) {
            if (! DoctorSlot::where('doctor_id', $doc->id)->exists()) {
                foreach ([1, 2, 3, 4, 5, 6] as $day) {
                    DoctorSlot::create([
                        'doctor_id' => $doc->id, 'weekday' => $day,
                        'start_time' => '09:00', 'end_time' => '14:00',
                        'slot_minutes' => 15, 'active' => true,
                    ]);
                }
            }
        }

        // Radiology exams.
        RadiologyExam::firstOrCreate(['name' => 'X-Ray Chest PA'], ['modality' => 'xray', 'payment_category_id' => $services['xray']->id, 'active' => true]);
        RadiologyExam::firstOrCreate(['name' => 'Ultrasound Abdomen & Pelvis'], [
            'modality' => 'ultrasound', 'payment_category_id' => $services['usg']->id,
            'report_template' => "Liver:\nGall bladder:\nPancreas:\nKidneys:\nImpression:", 'active' => true,
        ]);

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
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'General Medicine', 'doctor_percent' => 70, 'referral_percent' => 0]);
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'Gynaecology', 'doctor_percent' => 70, 'referral_percent' => 0]);
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'Orthopaedics', 'doctor_percent' => 70, 'referral_percent' => 0]);
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'Paediatrics', 'doctor_percent' => 70, 'referral_percent' => 0]);
            ShareRule::create(['share_policy_id' => $policy->id, 'department' => 'Surgery', 'doctor_percent' => 70, 'referral_percent' => 0]);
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

    private function medicalHistory(array $patients): void
    {
        $notes = [
            [0, 'Hypertension & Type 2 Diabetes', 'On Telmisartan 40mg OD and Metformin 500mg BD since 2022.'],
            [2, 'Sulfa Drug Allergy', 'Urticaria reported in 2021 after cotrimoxazole. Avoid sulfonamides.'],
            [4, 'Coronary Artery Disease', 'Prior PTCA in 2023; on Aspirin 75mg + Atorvastatin 20mg.'],
            [8, 'COPD', 'Ex-smoker, uses tiotropium inhaler.'],
        ];
        foreach ($notes as [$idx, $title, $desc]) {
            $p = $patients[$idx];
            MedicalHistory::firstOrCreate(
                ['patient_id' => $p->id, 'title' => $title],
                [
                    'description' => $desc,
                    'patient_name' => $p->name,
                    'patient_address' => $p->address,
                    'patient_phone' => $p->phone,
                    'img_url' => '',
                    'date' => now()->subDays(10)->toDateString(),
                    'registration_time' => now()->subDays(10),
                ]
            );
        }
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
            [8,  'GW-01',  4, 'Acute COPD exacerbation, on nebulization'],
            [9,  'GW-02',  2, 'Post-op appendectomy recovery'],
            [10, 'SP-01',  3, 'Dengue fever with thrombocytopenia monitoring'],
            [11, 'SP-02',  1, 'Tibia fracture ORIF post-operative care'],
            [12, 'PV-01',  2, 'Normal vaginal delivery observation'],
            [13, 'ICU-01', 3, 'Acute coronary observation & telemetry'],
        ];

        foreach ($active as [$pIdx, $bedNum, $daysAgo, $note]) {
            $patient = $patients[$pIdx];
            $bed = $beds[$bedNum];
            if (! AllotedBed::occupied()->where('bed_id', $bed->id)->exists()
                && ! AllotedBed::occupied()->where('patient', $patient->id)->exists()) {
                $admitAt = now()->subDays($daysAgo)->setTime(11, 30);
                AllotedBed::create([
                    'patient' => $patient->id,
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

    private function medicines(): array
    {
        $tablets = MedicineCategory::firstOrCreate(['category' => 'Tablets & Capsules'], ['description' => '']);
        $syrups = MedicineCategory::firstOrCreate(['category' => 'Syrups & Oral Liquids'], ['description' => '']);
        $injections = MedicineCategory::firstOrCreate(['category' => 'Injections & IV'], ['description' => '']);

        $rows = [
            ['Paracetamol 650mg (Dolo)',        $tablets,    500, '3.50',  '2.00',  'Paracetamol'],
            ['Amoxycillin + Clavulanate 625mg', $tablets,    180, '22.00', '14.00', 'Amoxycillin / Clavulanic Acid'],
            ['Pantoprazole 40mg',               $tablets,    300, '11.00', '6.50',  'Pantoprazole'],
            ['Metformin 500mg SR',              $tablets,    250, '5.00',  '3.00',  'Metformin'],
            ['Azithromycin 500mg',              $tablets,    140, '24.00', '16.00', 'Azithromycin'],
            ['Paracetamol Paediatric Syrup',    $syrups,      60, '58.00', '38.00', 'Paracetamol'],
            ['Ceftriaxone 1g Vial',             $injections,  85, '72.00', '48.00', 'Ceftriaxone'],
        ];

        $out = [];
        foreach ($rows as [$name, $cat, $qty, $sell, $buy, $generic]) {
            $out[] = Medicine::firstOrCreate(['name' => $name], [
                'category' => $cat->id,
                'quantity' => $qty,
                's_price' => $sell,
                'price' => $buy,
                'generic' => $generic,
                'box' => '',
                'company' => 'Indian Pharma',
                'effects' => '',
                'e_date' => now()->addYear()->toDateString(),
                'add_date' => now()->toDateString(),
            ]);
        }

        return $out;
    }

    private function opdQueueAndClinical(array $patients, array $doctors, array $services, array $medicines, User $reception): void
    {
        $today = now()->toDateString();
        if (Appointment::whereDate('date', $today)->count() >= 8) {
            return;
        }

        // 8 OPD visits in today's token queue across the 5 Indian doctors.
        $queue = [
            // [patientIdx, doctorIdx, time, status, token, bp, pulse, temp, weight, remarks, svcKey, payMode]
            [0, 0, '09:00', 'completed',       1, '136/86', '80', '98.4', '74', 'Hypertension & sugar review',     'opd_med',   'Cash'],
            [1, 0, '09:20', 'in consultation', 2, '122/78', '76', '99.2', '61', 'Seasonal viral fever, 3 days',    'opd_med',   'UPI'],
            [2, 0, '09:40', 'arrived',         3, '118/76', '78', '98.6', '71', 'Walk-in',                         'opd_med',   null],
            [3, 1, '09:30', 'completed',       1, '114/74', '74', '98.4', '59', 'Antenatal checkup 24 weeks',      'opd_gyn',   'UPI'],
            [4, 1, '10:00', 'arrived',         2, '120/80', '82', '98.6', '66', 'Routine gynaec follow-up',        'opd_gyn',   null],
            [5, 2, '10:15', 'in consultation', 1, '128/82', '80', '98.4', '68', 'Right knee osteoarthritis pain',  'opd_ortho', 'Card'],
            [6, 3, '10:30', 'arrived',         1, '98/64',  '98', '100.4','22', 'Walk-in',                         'opd_paed',  null],
            [7, 4, '11:00', 'scheduled',       null, null,   null, null,   null, 'Gallstone surgery pre-op review', 'opd_surg',  null],
        ];

        $cbc = LabCategory::firstOrCreate(['category' => 'Complete Blood Count (CBC)'], ['reference_value' => 'Hb 12-16 g/dL', 'description' => '']);
        $sugar = LabCategory::firstOrCreate(['category' => 'Fasting Blood Sugar'], ['reference_value' => '70-100 mg/dL', 'description' => '']);
        $usgExam = RadiologyExam::where('name', 'Ultrasound Abdomen & Pelvis')->first();

        foreach ($queue as $idx => [$pIdx, $dIdx, $time, $status, $token, $bp, $pulse, $temp, $weight, $remarks, $svcKey, $payMode]) {
            $patient = $patients[$pIdx];
            $doctor = $doctors[$dIdx];
            $start = now()->startOfDay()->setTimeFromTimeString($time);
            $end = (clone $start)->addMinutes(15);
            $checkIn = $token !== null ? (clone $start)->subMinutes(5) : null;

            $visit = Appointment::firstOrCreate(
                ['doctor' => $doctor->id, 's_time' => $start->toDateTimeString()],
                [
                    'patient' => $patient->id,
                    'date' => $today,
                    'time_slot' => $start->format('H:i') . ' - ' . $end->format('H:i'),
                    'e_time' => $end->toDateTimeString(),
                    's_time_key' => $start->format('YmdHi'),
                    'status' => $status,
                    'remarks' => $remarks,
                    'b_p' => $bp,
                    'pulse' => $pulse,
                    'temprature' => $temp,
                    'weight' => $weight,
                    'add_date' => $today,
                    'registration_time' => now()->toDateTimeString(),
                    'user' => (string) $reception->id,
                    'request' => '',
                    'visit_type' => 'first',
                    'token_no' => $token,
                    'checked_in_at' => $checkIn,
                    'consult_started_at' => in_array($status, ['in consultation', 'completed'], true) ? (clone $checkIn)->addMinutes(8) : null,
                    'checked_out_at' => $status === 'completed' ? (clone $checkIn)->addMinutes(22) : null,
                    'mode' => 'in_person',
                    'video_room' => null,
                ]
            );

            if ($token !== null && ! $visit->payment_id) {
                $inv = Billing::raise($patient, $doctor->id, [['service' => $services[$svcKey]]], 'opd', 'OPD visit, token ' . $token);
                $inv->update(['user' => (string) $reception->id]);
                $visit->update(['payment_id' => $inv->id]);

                if ($payMode !== null) {
                    $inv->payments()->create([
                        'amount' => $inv->gross_total,
                        'method' => $payMode,
                        'reference' => $payMode === 'UPI' ? 'UPI-TXN-' . (4010 + $idx) : ($payMode === 'Card' ? 'POS-' . (8800 + $idx) : 'OPD Counter'),
                        'paid_at' => now()->toDateTimeString(),
                        'received_by' => $reception->id,
                    ]);
                    $inv->update(['amount_received' => $inv->gross_total, 'status' => 'paid']);
                }
            }

            if ($idx === 0 && Consultation::where('appointment_id', $visit->id)->count() === 0) {
                Consultation::create([
                    'appointment_id' => $visit->id, 'patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'date' => $today,
                    'presenting_complaint' => 'Routine BP & diabetes follow-up.',
                    'history' => 'Compliant on oral medication; no giddiness or chest pain.',
                    'examination' => ['cvs' => ['status' => 'normal', 'note' => 'S1 S2 heard, no murmur'], 'rs' => ['status' => 'normal']],
                    'provisional_diagnosis' => 'Essential hypertension & T2DM, controlled',
                    'plan' => 'Continue current regimen; repeat FBS & CBC.',
                    'treatment' => 'Low-salt diet, 30 min daily walk.',
                    'follow_up_date' => now()->addDays(14)->toDateString(),
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

                $rx = Prescription::create([
                    'patient' => $patient->id, 'doctor' => $doctor->id, 'date' => $today,
                    'symptom' => 'Hypertension & T2DM follow-up', 'advice' => 'Review after 2 weeks with FBS report.',
                    'medicine' => 'Metformin 500mg SR (1-0-1, 30 days)', 'note' => '', 'state' => '', 'dd' => '', 'validity' => '',
                ]);
                PrescriptionMedicine::create([
                    'prescription_id' => $rx->id, 'medicine_id' => $medicines[3]->id,
                    'name' => $medicines[3]->name, 'dosage' => '1 tablet twice daily', 'duration' => '30 days',
                    'instructions' => 'After breakfast and dinner',
                ]);

                $lab = Lab::create([
                    'patient' => $patient->id, 'doctor' => $doctor->id, 'date' => $today, 'status' => 'requested',
                    'patient_name' => $patient->name, 'patient_phone' => $patient->phone, 'patient_address' => $patient->address,
                    'doctor_name' => $doctor->name, 'category_name' => '', 'report' => '', 'user' => (string) $doctor->id,
                    'date_string' => $today, 'cnic' => $patient->cnic ?? '', 'token_no' => (string) $token,
                ]);
                LabTest::create([
                    'lab_id' => $lab->id, 'lab_category_id' => $cbc->id, 'name' => $cbc->category,
                    'reference_value' => $cbc->reference_value, 'result' => '13.8 g/dL', 'status' => 'reported', 'reported_at' => now(),
                ]);
                LabTest::create([
                    'lab_id' => $lab->id, 'lab_category_id' => $sugar->id, 'name' => $sugar->category,
                    'reference_value' => $sugar->reference_value, 'result' => null, 'status' => 'requested',
                ]);
            }

            if ($idx === 3 && $usgExam && RadiologyOrder::where('appointment_id', $visit->id)->count() === 0) {
                $order = RadiologyOrder::place($patient, $doctor->id, [$usgExam->id], false, 'Routine anomaly / growth scan', $visit->id)[0];
                $order->update([
                    'status' => 'reported', 'performed_at' => now(), 'reported_at' => now(),
                    'findings' => 'Single live intrauterine foetus, normal cardiac activity, adequate liquor.',
                    'impression' => 'Normal 24-week gestation.',
                ]);
            }
        }
    }

    private function billsAndPayments(array $patients, array $doctors, array $services, User $reception, User $billing): void
    {
        // Only seed IPD / diagnostic sample bills if none exist beyond OPD visit fees.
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
