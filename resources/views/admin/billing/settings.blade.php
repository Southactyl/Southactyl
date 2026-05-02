@extends('layouts.admin')

@section('title')
    Billing Settings
@endsection

@section('content-header')
    <h1>Billing<small>Settings</small></h1>
@endsection

@section('content')
<div class="box"><div class="box-body">
    <p>Billing settings are managed via API endpoint <code>/api/application/billing/settings</code>.</p>
    <p>Currency changes are locked when financial activity exists.</p>
</div></div>
@endsection