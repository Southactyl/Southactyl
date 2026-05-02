@extends('layouts.admin')

@section('title')
    Billing
@endsection

@section('content-header')
    <h1>Billing<small>Overview</small></h1>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-4"><div class="box box-primary"><div class="box-body"><strong>Products</strong><div>{{ $productsCount }}</div></div></div></div>
        <div class="col-md-4"><div class="box box-warning"><div class="box-body"><strong>Open Invoices</strong><div>{{ $openInvoices }}</div></div></div></div>
        <div class="col-md-4"><div class="box box-success"><div class="box-body"><strong>Wallet Liability</strong><div>{{ $walletLiability }}</div></div></div></div>
    </div>
    <div class="row">
        <div class="col-xs-12">
            <a class="btn btn-default" href="{{ route('admin.billing.settings') }}">Settings</a>
            <a class="btn btn-primary" href="{{ route('admin.billing.products') }}">Products</a>
            <a class="btn btn-default" href="{{ route('admin.billing.services') }}">Services</a>
            <a class="btn btn-default" href="{{ route('admin.billing.invoices') }}">Invoices</a>
            <a class="btn btn-default" href="{{ route('admin.billing.transactions') }}">Transactions</a>
            <a class="btn btn-default" href="{{ route('admin.billing.wallets') }}">Wallets</a>
            <a class="btn btn-default" href="{{ route('admin.billing.gateways') }}">Gateways</a>
            <a class="btn btn-default" href="{{ route('admin.billing.webhooks') }}">Webhooks</a>
            <a class="btn btn-default" href="{{ route('admin.billing.audit') }}">Audit</a>
            <a class="btn btn-default" href="{{ route('admin.billing.revenue') }}">Revenue</a>
        </div>
    </div>
@endsection
