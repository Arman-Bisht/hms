{{--
  ICTHospital - day book: billing by department and patient group, doctor and
  hospital share per line, and collections by payment mode.

  Copyright (c) ICT Innovations <https://www.ictinnovations.com>
  Part of ICTHospital <https://www.icthospital.com>
  Licensed under the GNU General Public License v3.0.
--}}
@extends('layouts.master')
@section('content')
    @include('app.partials._alerts')
    @php($buckets = ['Private', 'Panel', 'Charity'])
    <div class="row">
        <div class="box col-md-12">
            <div class="box-inner">
                <div class="box-header well">
                    <h2><i class="glyphicon glyphicon-book"></i> Day book</h2>
                    <div class="box-icon noprint">
                        <button type="button" class="btn btn-default btn-sm" onclick="window.print()">Print Report</button>
                        <a href="{{ url('/day-book?' . http_build_query(array_merge(request()->query(), ['export' => 'csv']))) }}" class="btn btn-default btn-sm">Export CSV</a>
                    </div>
                </div>
                <div class="box-content">
                    <div class="print-only">
                        <strong>{{ hospital_info()['name'] }}</strong>
                        <p>{{ $filters['from'] }} to {{ $filters['to'] }} · {{ $filters['kind'] ? ucfirst($filters['kind']) : 'All patient groups' }}
                        @if ($filters['userId'])
                            @php($cashier = $users->firstWhere('id', $filters['userId']))
                            · Cashier {{ $cashier ? trim($cashier->firstname . ' ' . $cashier->lastname) : $filters['userId'] }}
                        @endif
                        </p>
                    </div>
                    <form method="get" class="noprint row">
                        <div class="col-md-2 form-group"><label>From</label><input type="date" name="from" class="form-control" value="{{ $filters['from'] }}"></div>
                        <div class="col-md-2 form-group"><label>To</label><input type="date" name="to" class="form-control" value="{{ $filters['to'] }}"></div>
                        <div class="col-md-3 form-group"><label>User</label><select name="user" class="form-control"><option value="">All</option>@foreach ($users as $u)<option value="{{ $u->id }}" {{ $filters['userId'] === (string) $u->id ? 'selected' : '' }}>{{ trim($u->firstname . ' ' . $u->lastname) ?: $u->login }}</option>@endforeach</select></div>
                        <div class="col-md-3 form-group"><label>Patient group</label><select name="kind" class="form-control"><option value="">All</option>@foreach ($buckets as $b)<option value="{{ strtolower($b) }}" {{ $filters['kind'] === strtolower($b) ? 'selected' : '' }}>{{ $b }}</option>@endforeach</select></div>
                        <div class="col-md-2 form-group"><label>&nbsp;</label><button class="btn btn-default btn-block">Search</button></div>
                    </form>

                    <div class="row">
                        <div class="col-md-7">
                            <h4>Department wise summary <small>net billed</small></h4>
                            <table class="table table-bordered table-condensed">
                                <thead><tr><th>Department</th>@foreach ($buckets as $b)<th class="text-right">{{ $b }}</th>@endforeach<th class="text-right">Grand total</th></tr></thead>
                                <tbody>
                                @forelse ($byDept as $dept => $row)
                                    <tr><td>{{ $dept }}</td>@foreach ($buckets as $b)<td class="text-right">{{ format_currency($row[$b] ?? 0) }}</td>@endforeach<td class="text-right"><strong>{{ format_currency(array_sum($row)) }}</strong></td></tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted">Nothing billed in this range.</td></tr>
                                @endforelse
                                </tbody>
                                @if ($byDept)
                                <tfoot><tr><th>Grand total</th>@foreach ($buckets as $b)<th class="text-right">{{ format_currency(collect($byDept)->sum(fn ($r) => $r[$b] ?? 0)) }}</th>@endforeach<th class="text-right">{{ format_currency(collect($byDept)->sum(fn ($r) => array_sum($r))) }}</th></tr></tfoot>
                                @endif
                            </table>
                        </div>
                        <div class="col-md-5">
                            <h4>Collected <small>by payment mode, same days</small></h4>
                            <table class="table table-bordered table-condensed">
                                @foreach (\App\Support\PaymentModes::labels() as $k => $label)
                                    <tr><th>{{ $label }}</th><td class="text-right">{{ format_currency($collections[$k]) }}</td></tr>
                                @endforeach
                                <tr class="success"><th>Subtotal</th><td class="text-right"><strong>{{ format_currency($collections['total']) }}</strong></td></tr>
                                @if ($collections['write_off'] > 0)<tr><th class="text-muted">Written off</th><td class="text-right text-muted">{{ format_currency($collections['write_off']) }}</td></tr>@endif
                            </table>
                        </div>
                    </div>

                    @if (! empty($kind_summary))
                        <h4>By kind of service <small>({{ hospital_currency() }})</small></h4>
                        <p>@foreach ($kind_summary as $k => $v)<span class="label label-default" style="margin-right:6px;font-size:12px">{{ \App\Support\ServiceKinds::label($k) }}: {{ number_format($v, 2) }} {{ hospital_currency() }}</span>@endforeach</p>
                    @endif
                    <h4>Services consultation wise</h4>
                    <div class="table-responsive">
                    <table class="table table-striped table-bordered table-condensed">
                        <thead><tr><th>Date</th><th>Invoice</th><th>Patient</th><th>Type</th><th>Service</th><th>Department</th><th class="text-right">Total sale</th><th class="text-right">Discount</th><th class="text-right">Net</th><th class="text-right">Doctor share</th><th class="text-right">Hospital share</th></tr></thead>
                        <tbody>
                        @foreach ($lines as $l)
                            <tr><td>{{ $l['date'] }}</td><td><a href="{{ url('/invoices/' . $l['invoice']) }}">#{{ $l['invoice'] }}</a></td><td>{{ $l['patient'] }}</td><td>{{ $l['type'] }}</td><td>{{ $l['service'] }}</td><td>{{ $l['department'] }}</td>
                                <td class="text-right">{{ format_currency($l['gross']) }}</td><td class="text-right">{{ format_currency($l['discount']) }}</td><td class="text-right">{{ format_currency($l['net']) }}</td><td class="text-right">{{ format_currency($l['doctor']) }}</td><td class="text-right">{{ format_currency($l['hospital']) }}</td></tr>
                        @endforeach
                        </tbody>
                        @if ($lines)
                        <tfoot><tr><th colspan="6" class="text-right">Total</th>@foreach (['gross', 'discount', 'net', 'doctor', 'hospital'] as $k)<th class="text-right">{{ format_currency(collect($lines)->sum($k)) }}</th>@endforeach</tr></tfoot>
                        @endif
                    </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
