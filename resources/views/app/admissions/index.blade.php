{{--
  ICTHospital - admissions list.

  Copyright (c) ICT Innovations <https://www.ictinnovations.com>
  Part of ICTHospital <https://www.icthospital.com>
  Licensed under the GNU General Public License v3.0.
--}}
@extends('layouts.master')
@section('content')
@php
    $may = fn ($permission) => \App\Support\Permissions::allows($permission);
    $specialties = \App\Models\AllotedBed::SPECIALTIES;
    $title = $report ? 'Admission and Discharge Report' : ($show === 'discharged' ? 'Discharges' : 'Admissions');
    $filters = array_filter(compact('show', 'specialty', 'from', 'to'));
@endphp

<div class="box-inner">
    <div class="box-header well">
        <h2>{{ $title }}@if ($specialty) — {{ $specialties[$specialty] }}@endif</h2>
        <div class="box-icon noprint">
            @if ($report)
                <button type="button" class="btn btn-default btn-sm" onclick="window.print()">Print Report</button>
            @else
                <a class="btn btn-default btn-sm" href="{{ url('/reports/admissions?' . http_build_query($filters)) }}">Open Report</a>
                @if ($may('admission_add'))
                    <a class="btn btn-primary btn-sm" href="{{ url('/admissions/create' . ($specialty ? '?specialty=' . $specialty : '')) }}">Admit Patient</a>
                @endif
            @endif
        </div>
    </div>
    <div class="box-content">
        @foreach (['success', 'error'] as $type)
            @if (session($type))
                <div class="alert {{ $type === 'error' ? 'alert-danger' : 'alert-success' }} noprint">{{ session($type) }}</div>
            @endif
        @endforeach
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger noprint">{{ $error }}</div>
        @endforeach
        <form method="get" class="form-inline noprint" style="margin-bottom:16px">
            <label for="admission-status">Status</label>
            <select id="admission-status" name="show" class="form-control">
                <option value="current" @selected($show === 'current')>On the ward</option>
                <option value="discharged" @selected($show === 'discharged')>Discharged</option>
                <option value="all" @selected($show === 'all')>All</option>
            </select>
            <label for="report-specialty">Specialty</label>
            <select id="report-specialty" name="specialty" class="form-control">
                <option value="">All specialties</option>
                @foreach ($specialties as $key => $label)
                    <option value="{{ $key }}" @selected($specialty === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($report)
                <label for="report-from">{{ $show === 'discharged' ? 'Discharged' : 'Admitted' }} from</label>
                <input id="report-from" type="date" class="form-control" name="from" value="{{ $from }}">
                <label for="report-to">To</label>
                <input id="report-to" type="date" class="form-control" name="to" value="{{ $to }}">
            @endif
            <button class="btn btn-default" type="submit">Apply</button>
        </form>

        @if ($report)
            <div class="print-only">
                <h3>{{ hospital_info()['name'] }}</h3>
                <p>{{ $title }}</p>
                <p>{{ $specialty ? $specialties[$specialty] : 'All specialties' }} ·
                    {{ ['current' => 'On the ward', 'discharged' => 'Discharged', 'all' => 'All stays'][$show] }}
                    @if ($from || $to)
                        · {{ $show === 'discharged' ? 'Discharged' : 'Admitted' }} {{ $from ?? 'any start date' }} to {{ $to ?? 'any end date' }}
                    @endif
                </p>
            </div>
        @endif

        @if ($admissions->isEmpty())
            <p class="text-muted">No stays match the selected filters.</p>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead><tr>
                        <th>Patient</th><th>Specialty</th><th>Ward</th><th>Bed</th><th>Admitted</th><th>Discharged</th>
                        @unless ($report)<th class="noprint">Actions</th>@endunless
                    </tr></thead>
                    <tbody>
                        @foreach ($admissions as $admission)
                            <tr>
                                <td>
                                    @if ($may('patient_view') && isset($patients[$admission->patient]))
                                        <a href="{{ url('/patients/' . $admission->patient) }}">{{ $patients[$admission->patient] }}</a>
                                    @else
                                        {{ $patients[$admission->patient] ?? 'Unknown patient' }}
                                    @endif
                                </td>
                                <td>{{ $admission->specialtyLabel() }}</td>
                                <td>{{ $categories[$admission->category] ?? '—' }}</td>
                                <td>{{ $beds->get($admission->bed_id)?->number ?? $admission->number }}</td>
                                <td>{{ $admission->a_time }}</td>
                                <td>{{ $admission->d_time ?: 'On the ward' }}</td>
                                @unless ($report)
                                    <td class="noprint">
                                        <a class="btn btn-default btn-sm" href="{{ url('/admissions/' . $admission->id) }}">
                                            {{ !$admission->d_time && $may('admission_discharge') ? 'View / Discharge' : 'View Stay' }}
                                        </a>
                                    </td>
                                @endunless
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($report)
                <p>{{ $admissions->count() }} {{ $admissions->count() === 1 ? 'stay' : 'stays' }}</p>
            @else
                <div class="noprint">
                    @if ($admissions->previousPageUrl())<a class="btn btn-default" href="{{ $admissions->previousPageUrl() }}">Previous</a>@endif
                    @if ($admissions->nextPageUrl())<a class="btn btn-default" href="{{ $admissions->nextPageUrl() }}">Next</a>@endif
                    <span>{{ $admissions->firstItem() }}–{{ $admissions->lastItem() }} of {{ $admissions->total() }}</span>
                </div>
            @endif
        @endif
    </div>
</div>
@stop
