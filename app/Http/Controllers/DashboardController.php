<?php

/**
 * ICTHospital dashboard controller.
 *
 * Copyright (c) ICT Innovations <https://www.ictinnovations.com>
 * Part of ICTHospital <https://www.icthospital.com>
 * Licensed under the GNU General Public License v3.0.
 */

namespace App\Http\Controllers;

use App\Models\AllotedBed;
use App\Models\Bed;
use App\Models\Patient;
use App\Models\Payment;
use App\Support\Permissions;

class DashboardController extends BaseController
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $heading = match (strtolower((string) auth()->user()->group)) {
            'admin' => 'Admin Dashboard',
            'doctor' => 'Doctor Dashboard',
            'accountant' => 'Billing Dashboard',
            'nurse' => 'Ward Dashboard',
            'receptionist' => 'Reception Dashboard',
            default => 'Hospital Dashboard',
        };

        $patientCount = Permissions::allows('patient_view') ? Patient::count() : null;
        $admittedCount = Permissions::allows('admission_view') ? AllotedBed::occupied()->count() : null;
        $dischargedCount = Permissions::allows('admission_view')
            ? AllotedBed::whereNotNull('d_time')->count()
            : null;
        $freeBeds = Permissions::allows('bed_view')
            ? Bed::whereNotIn('id', AllotedBed::occupied()->whereNotNull('bed_id')->select('bed_id'))->count()
            : null;

        $invoiceCount = Permissions::allows('invoice_view') ? Payment::count() : null;

        return view('dashboard', compact(
            'heading', 'patientCount', 'admittedCount', 'dischargedCount', 'freeBeds', 'invoiceCount'
        ));
    }
}
