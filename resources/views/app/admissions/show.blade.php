{{--
  ICTHospital - one admission.

  Copyright (c) ICT Innovations <https://www.ictinnovations.com>
  Part of ICTHospital <https://www.icthospital.com>
  Licensed under the GNU General Public License v3.0.
--}}
@extends('layouts.master')
@section('style')
@stop
@section('content')

    @if (session('success'))
        <div class="alert alert-success noprint">{{ session('success') }}</div>
    @endif
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger noprint">{{ $error }}</div>
    @endforeach

    @if (Session::get('error'))
        <div class="alert alert-danger">
            <button data-dismiss="alert" class="close" type="button">&times;</button>
            {{ Session::get('error') }}
        </div>
    @endif

    <div class="row">
        <div class="box col-md-10">
            <div class="box-inner">
                <div data-original-title="" class="box-header well">
                    <h2><i class="glyphicon glyphicon-log-in"></i>
                        {{ $patient ? $patient->name : 'Unknown patient' }}
                        <small>{{ $admission->d_time ? 'discharged' : 'on the ward' }}</small>
                    </h2>
                    <div class="box-icon">
                        <button type="button" onclick="window.print()" class="btn btn-default btn-sm"><i class="glyphicon glyphicon-print"></i> Print {{ $admission->d_time ? 'Discharge Summary' : 'Stay Summary' }}</button>
                        @if ($patient && \App\Support\Permissions::allows('payment_add'))<a href="{{ url('/settlement?patient=' . $patient->id) }}" class="btn btn-default btn-sm"><i class="glyphicon glyphicon-check"></i> Final Settlement</a>@endif
                        @if ($patient && \App\Support\Permissions::allows('payment_add'))
                            <a href="{{ url('/invoices/create?patient=' . $patient->id . '&setting=ipd') }}" class="btn btn-default btn-sm">New Inpatient Invoice</a>
                        @endif
                        <a href="{{ url('/admissions') }}" class="btn btn-default btn-sm">Back to admissions</a>
                    </div>
                </div>
                <div class="box-content">

                    @php($hosp = hospital_info())
                    <div class="print-only" style="margin-bottom:14px;border-bottom:2px solid #333;padding-bottom:8px;">
                        <h3 style="margin:0;">{{ $hosp['name'] }}</h3>
                        <div style="font-size:12px;color:#444;">{{ $hosp['address'] }}@if($hosp['phone']) &middot; {{ $hosp['phone'] }}@endif</div>
                        <div style="font-size:13px;font-weight:bold;margin-top:6px;">IPD {{ $admission->d_time ? 'Discharge' : 'Inpatient Stay' }} Summary</div>
                    </div>

                    <table class="table table-striped">
                        <tbody>
                            <tr>
                                <th style="width:220px">Patient</th>
                                <td>
                                    @if ($patient)
                                        <a href="{{ url('/patients/' . $patient->id) }}">{{ $patient->name }}</a>
                                        ({{ $patient->patient_id }})
                                        @if ($patient->cnic) &middot; Aadhaar / ID: {{ $patient->cnic }}@endif
                                    @else
                                        Unknown
                                    @endif
                                </td>
                            </tr>
                            <tr><th>Specialty</th><td>{{ $admission->specialtyLabel() }}</td></tr>
                            <tr><th>Ward</th><td>{{ $categories[$admission->category] ?? '-' }}</td></tr>
                            <tr><th>Bed</th><td>{{ $bed ? $bed->number : $admission->number }}</td></tr>
                            <tr><th>Admitted</th><td>{{ $admission->a_time }}</td></tr>
                            <tr>
                                <th>Discharged</th>
                                <td>{{ $admission->d_time ?: 'Still on the ward' }}</td>
                            </tr>
                            <tr>
                                <th>Length of stay</th>
                                <td>
                                    @php($from = $admission->a_time ? \Carbon\Carbon::parse($admission->a_time) : null)
                                    @php($to = $admission->d_time ? \Carbon\Carbon::parse($admission->d_time) : now())
                                    {{ $from ? $from->diffForHumans($to, ['parts' => 2, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) : '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    @if ($patientInvoices->isNotEmpty())
                        <h4>Patient Billing History</h4>
                        <table class="table table-bordered table-condensed">
                            <thead><tr><th>Invoice</th><th>Date</th><th>Setting</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Balance</th><th>Status</th></tr></thead>
                            <tbody>
                            @foreach ($patientInvoices as $inv)
                                <tr>
                                    <td><a href="{{ url('/invoices/' . $inv->id) }}">#{{ $inv->id }}</a></td>
                                    <td>{{ $inv->date }}</td>
                                    <td>{{ strtoupper($inv->care_setting ?: 'opd') }}</td>
                                    <td class="text-right">{{ format_currency($inv->gross_total) }}</td>
                                    <td class="text-right">{{ format_currency($inv->paid()) }}</td>
                                    <td class="text-right">{{ format_currency($inv->balance()) }}</td>
                                    <td>{{ ucfirst($inv->settlement()) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif

                    @if (!$admission->d_time && \App\Support\Permissions::allows('admission_discharge'))
                        <form role="form" method="post"
                              action="{{ url('/admissions/' . $admission->id . '/discharge') }}" class="form-inline noprint">
                            {{ csrf_field() }}
                            <div class="form-group">
                                <label>Discharge at</label>
                                <input type="datetime-local" name="d_time" class="form-control">
                            </div>
                            <button type="submit" class="btn btn-primary">Discharge</button>
                            <span class="help-block">Leave the time blank to discharge now.</span>
                        </form>
                    @endif

                    <p class="print-only" style="margin-top:42px;">Attending Doctor ______________________ &nbsp; &nbsp; Authorised Signatory ______________________</p>

                </div>
            </div>
        </div>
    </div>
@stop
@section('script')
@stop
