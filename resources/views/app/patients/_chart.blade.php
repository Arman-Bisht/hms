{{--
  ICTHospital - patient chart, shown under the patient's details.

  Everything recorded against one patient, newest first, each read from the module
  that owns it: history notes, OPD visits with vitals, prescriptions, lab results,
  ward stays and billing. Each section links to that module for adding or editing.

  Copyright (c) ICT Innovations <https://www.ictinnovations.com>
  Part of ICTHospital <https://www.icthospital.com>
  Licensed under the GNU General Public License v3.0.
--}}
@php($onWard = $admissions->firstWhere('d_time', null))
@php($pid = $patient->id)
@php($may = fn ($p) => \App\Support\Permissions::allows($p))
<style>.patient-chart-section { margin-top: 22px; } .patient-chart-section h4 { border-bottom: 1px solid #e5e5e5; padding-bottom: 6px; }</style>

@if ($may('admission_view'))
<div class="patient-chart-section" id="chart-admissions">
    <h4><i class="glyphicon glyphicon-bed"></i> Admissions (IPD)
        @if (! $onWard && $may('admission_add'))
            <a href="{{ url('/admissions/create?patient=' . $pid) }}" class="btn btn-default btn-xs pull-right">Admit</a>
        @endif</h4>
    @if ($admissions->isEmpty())
        <p class="text-muted">No admissions yet.</p>
    @else
        <table class="table table-condensed table-striped">
            <thead><tr><th>Specialty</th><th>Ward</th><th>Bed</th><th>Admitted</th><th>Discharged</th><th>Days</th><th style="width:60px"></th></tr></thead>
            <tbody>
            @foreach ($admissions as $stay)
                @php($from = $stay->a_time ? \Illuminate\Support\Carbon::parse($stay->a_time) : null)
                @php($to = $stay->d_time ? \Illuminate\Support\Carbon::parse($stay->d_time) : now())
                <tr>
                    <td>{{ $stay->specialtyLabel() }}</td>
                    <td>{{ $bedCategories[$stay->category] ?? '-' }}</td>
                    <td>{{ optional($beds->get($stay->bed_id))->number ?? $stay->number }}</td>
                    <td>{{ $stay->a_time ?: '-' }}</td>
                    <td>@if ($stay->d_time){{ $stay->d_time }}@else<span class="label label-info">On the ward</span>@endif</td>
                    <td>{{ $from ? max(1, (int) ceil($from->diffInHours($to) / 24)) : '-' }}</td>
                    <td><a href="{{ url('/admissions/' . $stay->id) }}">Open</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

@endif

@if ($may('invoice_view') || $may('payment_add'))
<div class="patient-chart-section" id="chart-billing">
    <h4><i class="glyphicon glyphicon-usd"></i> Billing and payments
        @if ($may('payment_add'))<a href="{{ url('/invoices/create?patient=' . $pid) }}" class="btn btn-default btn-xs pull-right">New invoice</a>@endif</h4>
    @if ($may('invoice_view'))
        <p>Billed {{ format_currency($billed) }} · Paid {{ format_currency($paid) }} · Outstanding {{ format_currency($outstanding) }}</p>
    @endif
    @if ($may('invoice_view') && $invoices->isEmpty())
        <p class="text-muted">No invoices yet.</p>
    @elseif ($may('invoice_view'))
        <table class="table table-condensed table-striped">
            <thead><tr><th>Invoice</th><th>Date</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Balance</th><th>Status</th><th style="width:60px"></th></tr></thead>
            <tbody>
            @foreach ($invoices as $invoice)
                @php($invoicePaid = $invoice->paid())
                @php($invoiceBalance = $invoice->balance())
                @php($state = $invoice->settlement())
                <tr>
                    <td>#{{ $invoice->id }}</td>
                    <td>{{ $invoice->date }}</td>
                    <td class="text-right">{{ format_currency($invoice->gross_total) }}</td>
                    <td class="text-right">{{ format_currency($invoicePaid) }}</td>
                    <td class="text-right">{{ format_currency($invoiceBalance) }}</td>
                    <td><span class="label label-{{ ['paid' => 'success', 'part paid' => 'warning'][$state] ?? 'danger' }}">{{ ucfirst($state) }}</span></td>
                    <td><a href="{{ url('/invoices/' . $invoice->id) }}">Open</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

@endif
