{{--
  ICTHospital - printable OPD token slip (thermal printer width).

  Copyright (c) ICT Innovations <https://www.ictinnovations.com>
  Part of ICTHospital <https://www.icthospital.com>
  Licensed under the GNU General Public License v3.0.
--}}
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Token {{ $visit->token_no }}</title>
<style>
  @page { margin: 4mm; }
  body { font-family: Arial, sans-serif; width: 72mm; margin: 6px auto; text-align: center; color: #000; }
  .tok { font-size: 54px; font-weight: bold; margin: 6px 0; }
  .small { font-size: 12px; line-height: 1.5; }
  hr { border: 0; border-top: 1px dashed #000; }
  @media print { button, .noprint { display: none !important; } body { margin: 0 auto; } }
</style>
</head>
<body>
  @php($hosp = hospital_info())
  @php($visitFee = $visit->payment_id ? \App\Models\Payment::find($visit->payment_id) : null)
  <div class="small"><strong>{{ $hosp['name'] }}</strong></div>
  @if ($hosp['address'])<div class="small" style="font-size:10px;color:#333">{{ $hosp['address'] }}@if($hosp['phone'])<br>{{ $hosp['phone'] }}@endif</div>@endif
  <hr>
  <div class="small">OPD Token</div>
  <div class="tok">{{ $visit->token_no }}</div>
  <div class="small">
    {{ optional($doctor)->name }}<br>
    {{ optional($patient)->name }} &middot; MR {{ optional($patient)->patient_id }}<br>
    {{ \Carbon\Carbon::parse($visit->checked_in_at ?: now())->format('d M Y, H:i') }}<br>
    @if ($visitFee)Fee: {{ format_currency($visitFee->gross_total) }} ({{ ucfirst($visitFee->settlement()) }})<br>@endif
    @if ($ahead > 0){{ $ahead }} patient(s) ahead of you @endif
  </div>
  <hr>
  <button class="noprint" onclick="window.print()">Print</button>
</body>
</html>
