@extends('layouts.admin')

@section('title')
    Billing Services
@endsection

@section('content-header')
    <h1>Billing<small>Services</small></h1>
@endsection

@section('content')
<div class="box"><div class="box-body table-responsive no-padding">
<table class="table table-hover">
<thead><tr><th>ID</th><th>User</th><th>Product</th><th>Status</th><th>Server</th><th>Next Due</th></tr></thead>
<tbody>
@foreach($services as $service)
<tr>
<td>{{ $service->id }}</td>
<td>{{ optional($service->user)->email }}</td>
<td>{{ optional($service->product)->name }}</td>
<td>{{ $service->status }}</td>
<td>{{ $service->server_id ?? '-' }}</td>
<td>{{ $service->next_due_at ?? '-' }}</td>
</tr>
@endforeach
</tbody></table></div><div class="box-footer">{{ $services->links() }}</div></div>
@endsection