@extends('layouts.admin')

@section('title')
    Billing Invoices
@endsection

@section('content-header')
    <h1>Billing<small>Invoices</small></h1>
@endsection

@section('content')
<div class="box">
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover">
            <thead><tr><th>#</th><th>User</th><th>Status</th><th>Total</th><th>Due</th></tr></thead>
            <tbody>
            @foreach($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->invoice_number }}</td>
                    <td>{{ optional($invoice->user)->email }}</td>
                    <td>{{ $invoice->status }}</td>
                    <td>{{ $invoice->total }}</td>
                    <td>{{ $invoice->amount_due }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="box-footer">{{ $invoices->links() }}</div>
</div>
@endsection