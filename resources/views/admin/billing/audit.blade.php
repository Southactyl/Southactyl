@extends('layouts.admin')

@section('title')
    Billing Audit
@endsection

@section('content-header')
    <h1>Billing<small>Audit</small></h1>
@endsection

@section('content')
<div class="box"><div class="box-body table-responsive no-padding">
<table class="table table-hover">
<thead><tr><th>ID</th><th>Actor</th><th>Action</th><th>Subject</th><th>Reason</th><th>When</th></tr></thead>
<tbody>
@foreach($logs as $log)
<tr>
<td>{{ $log->id }}</td>
<td>{{ $log->actor_id ?? '-' }}</td>
<td>{{ $log->action }}</td>
<td>{{ $log->subject_type }}#{{ $log->subject_id }}</td>
<td>{{ $log->reason ?? '-' }}</td>
<td>{{ $log->created_at }}</td>
</tr>
@endforeach
</tbody></table></div><div class="box-footer">{{ $logs->links() }}</div></div>
@endsection