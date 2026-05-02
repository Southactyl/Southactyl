@extends('layouts.admin')

@section('title')
    Billing Transactions
@endsection

@section('content-header')
    <h1>Billing<small>Transactions</small></h1>
@endsection

@section('content')
<div class="box"><div class="box-body table-responsive no-padding">
<table class="table table-hover">
<thead><tr><th>ID</th><th>Invoice</th><th>Type</th><th>Status</th><th>Amount</th><th>Gateway</th></tr></thead>
<tbody>
@foreach($transactions as $tx)
<tr>
<td>{{ $tx->id }}</td>
<td>{{ optional($tx->invoice)->invoice_number ?? '-' }}</td>
<td>{{ $tx->type }}</td>
<td>{{ $tx->status }}</td>
<td>{{ $tx->amount }}</td>
<td>{{ $tx->gateway ?? '-' }}</td>
</tr>
@endforeach
</tbody></table></div><div class="box-footer">{{ $transactions->links() }}</div></div>
@endsection