<?php
/**
 * ICTHospital - dashboard feature tests.
 *
 * Dashboards expose workflow links according to each account's role and grants.
 *
 * Copyright (c) ICT Innovations <https://www.ictinnovations.com>
 * Part of ICTHospital <https://www.icthospital.com>
 * Licensed under the GNU General Public License v3.0.
 */

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Database\Seeders\IndianHospitalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    use RefreshDatabase;

    public function test_retired_modules_are_outside_the_client_workflow(): void
    {
        $this->actingAs(User::create([
            'firstname' => 'Test', 'lastname' => 'Desk', 'login' => 'desk',
            'email' => 'desk@example.test', 'desc' => '', 'group' => 'Admin',
            'password' => bcrypt('secret'),
        ]));

        $this->get('/dashboard')->assertOk()->assertSee('Register Patient')->assertSee('Open Billing')
            ->assertDontSee('Appointments')->assertDontSee('Pharmacy');
        foreach (['appointments', 'opd/queue', 'consultations', 'lab', 'radiology', 'medicines',
            'pharmacy', 'prescriptions', 'staff/nurse', 'reports/lab', 'reports/drug-usage', 'accounting'] as $path) {
            $this->get('/' . $path)->assertNotFound();
        }
    }

    public function test_demo_accounts_sign_in_to_distinct_dashboards_with_enforced_permissions(): void
    {
        config(['app.otp' => 'No']);
        $this->seed(IndianHospitalDemoSeeder::class);
        $credentials = collect(IndianHospitalDemoSeeder::DEMO_ACCOUNTS)->keyBy('login');

        $this->post('/users/login', $credentials['admin'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Admin Dashboard')
            ->assertSee('Manage Permissions')->assertSee('Billing Day Book')->assertSee('Admit Patient');
        $this->get('/permission')->assertOk();
        $this->get('/users/logout')->assertRedirect('/');

        $this->post('/users/login', $credentials['doctor'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Doctor Dashboard')->assertSee('Specialty Admissions')
            ->assertDontSee('New Invoice')->assertDontSee('Manage Permissions');
        $this->get('/admissions?specialty=urology')->assertOk();
        $this->get('/invoices')->assertRedirect('/no-permission');
        $this->post('/invoices')->assertRedirect('/no-permission');
        $this->get('/permission')->assertRedirect('page-not-found');
        $this->get('/users/logout')->assertRedirect('/');

        $this->post('/users/login', $credentials['billing'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Billing Dashboard')->assertSee('New Invoice')
            ->assertSee('Final Settlement')->assertSee('Billing Day Book')
            ->assertDontSee('Admit Patient')->assertDontSee('Manage Permissions');
        $this->get('/invoices/create')->assertOk();
        $this->get('/day-book')->assertOk();
        $this->get('/admissions/create')->assertRedirect('/no-permission');
        $this->post('/admissions')->assertRedirect('/no-permission');
        $this->get('/permission')->assertRedirect('page-not-found');
    }

    public function test_bed_occupancy_ignores_discharged_stays(): void
    {
        $this->actingAs(User::create([
            'firstname' => 'Test', 'lastname' => 'Ward', 'login' => 'ward',
            'email' => 'ward@example.test', 'desc' => '', 'group' => 'Admin',
            'password' => bcrypt('secret'),
        ]));
        $ward = \App\Models\BedCategory::create(['category' => 'General', 'description' => '']);
        $beds = collect(['G1', 'G2', 'G3', 'G4'])->map(fn ($n) => \App\Models\Bed::create([
            'category' => $ward->id, 'number' => $n, 'description' => '',
            'status' => 'free', 'bed_id' => '', 'last_a_time' => null, 'last_d_time' => null,
        ]));
        $patients = collect(['Amina', 'Bilal'])->map(fn ($n, $i) => Patient::create([
            'name' => $n, 'patient_id' => '00000' . ($i + 1), 'img_url' => '', 'email' => '',
            'doctor' => '', 'address' => '', 'phone' => '', 'sex' => '', 'age' => '',
            'bloodgroup' => '', 'ion_user_id' => '', 'how_added' => 'test',
        ]));

        // Two stays, one already discharged: one bed of four is occupied, not two.
        $this->post('/admissions', ['specialty' => 'medical', 'patient' => $patients[0]->id, 'bed_id' => $beds[0]->id])->assertSessionHasNoErrors();
        $this->post('/admissions', ['specialty' => 'medical', 'patient' => $patients[1]->id, 'bed_id' => $beds[1]->id])->assertSessionHasNoErrors();
        $stay = \App\Models\AllotedBed::where('patient', $patients[1]->id)->first();
        $this->post('/admissions/' . $stay->id . '/discharge', ['d_time' => now()->addMinute()->format('Y-m-d H:i')]);

        $response = $this->get('/dashboard')->assertOk();
        $this->assertSame(1, $response->viewData('admittedCount'));
        $this->assertSame(3, $response->viewData('freeBeds'));
    }
}
