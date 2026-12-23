@extends('layouts.master')
@section('content')
@php($may = fn ($permission) => \App\Support\Permissions::allows($permission))
<h1>{{ $heading }}</h1>
<div class="row">
    @foreach ([
        ['Patients', $patientCount, '/patients'],
        ['On the Ward', $admittedCount, '/admissions'],
        ['Discharges', $dischargedCount, '/admissions?show=discharged'],
        ['Available Beds', $freeBeds, '/beds'],
        ['Invoices', $invoiceCount, '/invoices'],
    ] as [$label, $count, $path])
        @if ($count !== null)
            <div class="col-sm-6 col-xl-3">
                <a class="well" style="display:block" href="{{ url($path) }}">
                    {{ $label }} <strong>{{ number_format($count) }}</strong>
                </a>
            </div>
        @endif
    @endforeach
</div>
<div class="noprint">
    @if ($may('patient_add'))
        <a class="btn btn-primary" href="{{ url('/patients/create') }}">Register Patient</a>
    @endif
    @if ($may('admission_add'))
        <a class="btn btn-default" href="{{ url('/admissions/create') }}">Admit Patient</a>
    @endif
    @if ($may('invoice_view'))
        <a class="btn btn-default" href="{{ url('/invoices') }}">Open Billing</a>
    @endif
    @if ($may('payment_add'))
        <a class="btn btn-default" href="{{ url('/invoices/create') }}">New Invoice</a>
        <a class="btn btn-default" href="{{ url('/settlement') }}">Final Settlement</a>
    @endif
    @if ($may('cash_close'))
        <a class="btn btn-default" href="{{ url('/cash-close') }}">Shift Cash Close</a>
    @endif
    @if ($may('view_payment_reports'))
        <a class="btn btn-default" href="{{ url('/day-book') }}">Billing Day Book</a>
    @endif
    @if ($may('admission_view') || $may('bed_view') || $may('view_payment_reports') || $may('doctor_share_view'))
        <a class="btn btn-default" href="{{ url('/reports') }}">View Reports</a>
    @endif
    @if (auth()->user()->group === 'Admin')
        <a class="btn btn-default" href="{{ url('/users') }}">Manage User Accounts</a>
        <a class="btn btn-default" href="{{ url('/permission') }}">Manage Permissions</a>
    @endif
</div>
@if ($may('admission_view'))
    <section class="box-inner" style="margin-top:24px">
        <div class="box-header well"><h2>Specialty Admissions</h2></div>
        <div class="box-content">
            @foreach (\App\Models\AllotedBed::SPECIALTIES as $key => $specialty)
                <a class="btn btn-default" href="{{ url('/admissions?specialty=' . $key) }}">{{ $specialty }}</a>
            @endforeach
        </div>
    </section>
@endif
@stop
