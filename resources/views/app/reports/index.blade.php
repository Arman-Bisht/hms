{{--
  ICTHospital - the report menu.

  Each card is hidden unless the signed in role can open what it points at, the
  same rule the sidebar uses. A menu of links that bounce reads as a broken
  application rather than as a restriction.

  Copyright (c) ICT Innovations <https://www.ictinnovations.com>
  Part of ICTHospital <https://www.icthospital.com>
  Licensed under the GNU General Public License v3.0.
--}}
@extends('layouts.master')
@section('content')
@php($may = fn ($permission) => \App\Support\Permissions::allows($permission))
<div class="box-inner">
    <div class="box-header well"><h2>Reports</h2></div>
    <div class="box-content">
        <ul class="list-group">
            @if ($may('admission_view'))
                <li class="list-group-item"><a href="{{ url('/reports/admissions') }}">Admissions and Discharges</a></li>
            @endif
            @if ($may('bed_view'))
                <li class="list-group-item"><a href="{{ url('/reports/occupancy') }}">Bed Occupancy</a></li>
            @endif
            @if ($may('view_payment_reports'))
                <li class="list-group-item"><a href="{{ url('/day-book') }}">Billing Day Book</a></li>
                <li class="list-group-item"><a href="{{ url('/reports/debtors') }}">Outstanding Balances</a></li>
            @endif
            @if ($may('doctor_share_view'))
                <li class="list-group-item"><a href="{{ url('/doctor-share') }}">Doctor Shares</a></li>
            @endif
        </ul>
    </div>
</div>
@stop
