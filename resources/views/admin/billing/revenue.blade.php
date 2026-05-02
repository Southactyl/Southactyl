@extends('layouts.admin')

@section('title')
    Billing Revenue
@endsection

@section('content-header')
    <h1>Billing<small>Revenue</small></h1>
@endsection

@section('content')
<div class="row">
<div class="col-md-3"><div class="box box-primary"><div class="box-body"><strong>Gross Revenue</strong><div>{{ $gross }}</div></div></div></div>
<div class="col-md-3"><div class="box box-success"><div class="box-body"><strong>Net Revenue</strong><div>{{ $net }}</div></div></div></div>
<div class="col-md-3"><div class="box box-warning"><div class="box-body"><strong>Refunds</strong><div>{{ $refunds }}</div></div></div></div>
<div class="col-md-3"><div class="box box-danger"><div class="box-body"><strong>Wallet Liability</strong><div>{{ $walletLiability }}</div></div></div></div>
</div>
@endsection