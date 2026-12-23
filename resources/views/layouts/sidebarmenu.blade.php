{{--
  Copyright (c) ICT Innovations <https://www.ictinnovations.com>
  Part of ICTHospital <https://www.icthospital.com>
  Licensed under the GNU General Public License v3.0.
--}}
@php
    $hosp = hospital_info();
    $may = fn ($permission) => collect(explode('|', $permission))->contains(fn ($key) => \App\Support\Permissions::allows($key));
    $operations = [
        ['Patients', 'patients', 'patient_view', 'user'],
        ['Admissions', 'admissions', 'admission_view', 'log-in'],
        ['Discharges', 'admissions?show=discharged', 'admission_view', 'log-out'],
        ['Billing', 'invoices', 'invoice_view', 'credit-card'],
        ['Final Settlement', 'settlement', 'payment_add', 'check'],
        ['Shift Cash Close', 'cash-close', 'cash_close', 'lock'],
        ['Reports', 'reports', 'admission_view|bed_view|view_payment_reports|doctor_share_view', 'stats'],
    ];
    $setup = [
        ['Beds', 'beds', 'bed_view', 'bed'],
        ['Ward Types', 'beds/categories', 'ward_view', 'th-list'],
        ['Doctors', 'doctors', 'doctor_view', 'user'],
        ['Billable Services', 'services', 'service_view', 'list'],
        ['Pricing', 'pricing', 'service_view', 'tags'],
    ];
    $isAdmin = auth()->user()?->group === 'Admin';
    $currentAdmissionList = request()->input('show', 'current') !== 'discharged';
@endphp
<nav class="sidebar-nav nav-canvas-thumb" aria-label="Hospital navigation">
    <a class="ih-brand" href="{{ url('/dashboard') }}" style="gap:10px;text-decoration:none">
        <img src="{{ asset($hosp['logo']) }}" alt="" style="height:34px;width:auto">
        <span>{{ $hosp['short_name'] }}</span>
    </a>
    <ul class="nav nav-pills nav-stacked main-menu">
        <li><a href="{{ url('/dashboard') }}"><i class="glyphicon glyphicon-home"></i> Dashboard</a></li>
        @foreach ($operations as [$label, $path, $permission, $icon])
            @if ($may($permission))
                @php
                    $active = request()->is($path, $path . '/*');
                    if ($path === 'admissions') {
                        $active = $active && $currentAdmissionList && !request()->filled('specialty');
                    } elseif ($path === 'admissions?show=discharged') {
                        $active = request()->is('admissions') && !$currentAdmissionList;
                    }
                @endphp
                <li><a class="{{ $active ? 'active' : '' }}" href="{{ url($path) }}">
                    <i class="glyphicon glyphicon-{{ $icon }}"></i> {{ $label }}
                </a></li>
            @endif
        @endforeach
        @if ($may('admission_view'))
            <li class="nav-header">Specialties</li>
            @foreach (\App\Models\AllotedBed::SPECIALTIES as $key => $label)
                <li><a class="{{ request()->is('admissions') && request('specialty') === $key && $currentAdmissionList ? 'active' : '' }}"
                    href="{{ url('/admissions?' . http_build_query(['specialty' => $key])) }}">{{ $label }}</a></li>
            @endforeach
        @endif
        @if ($isAdmin || $may('bed_view|ward_view|doctor_view|service_view'))
            <li class="nav-header">Setup</li>
            @foreach ($setup as [$label, $path, $permission, $icon])
                @if ($may($permission))
                    <li><a href="{{ url($path) }}"><i class="glyphicon glyphicon-{{ $icon }}"></i> {{ $label }}</a></li>
                @endif
            @endforeach
            @if ($may('branch_view'))
                <li><a href="{{ url('/hospital-branches') }}"><i class="glyphicon glyphicon-map-marker"></i> Branches</a></li>
            @endif
            @if ($isAdmin)
                <li><a href="{{ url('/users') }}"><i class="glyphicon glyphicon-user"></i> User Accounts</a></li>
                <li><a href="{{ url('/permission') }}"><i class="glyphicon glyphicon-lock"></i> Permissions</a></li>
                <li><a href="{{ url('/institute') }}"><i class="glyphicon glyphicon-cog"></i> Hospital Information</a></li>
            @endif
        @endif
        <li><a href="{{ url('/settings') }}"><i class="glyphicon glyphicon-user"></i> My Profile</a></li>
        <li><a href="{{ url('/users/logout') }}"><i class="glyphicon glyphicon-off"></i> Sign Out</a></li>
    </ul>
</nav>
