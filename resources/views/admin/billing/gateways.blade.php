@extends('layouts.admin')

@section('title')
    Billing Gateways
@endsection

@section('content-header')
    <h1>Billing<small>Gateways</small></h1>
@endsection

@section('content')
<div class="box"><div class="box-body table-responsive no-padding">
<table class="table table-hover">
<thead><tr><th>Driver</th><th>Enabled</th><th>Mode</th><th>Last Webhook</th></tr></thead>
<tbody>
@foreach($gateways as $gateway)
<tr>
<td>{{ $gateway->driver }}</td>
<td>{{ $gateway->is_enabled ? 'yes' : 'no' }}</td>
<td>{{ $gateway->is_test_mode ? 'test' : 'live' }}</td>
<td>{{ $gateway->last_webhook_at ?? '-' }}</td>
</tr>
@endforeach
</tbody></table></div><div class="box-footer">{{ $gateways->links() }}</div></div>
@endsection