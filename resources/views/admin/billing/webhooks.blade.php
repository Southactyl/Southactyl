@extends('layouts.admin')

@section('title')
    Billing Webhooks
@endsection

@section('content-header')
    <h1>Billing<small>Webhooks</small></h1>
@endsection

@section('content')
<div class="box"><div class="box-body table-responsive no-padding">
<table class="table table-hover">
<thead><tr><th>ID</th><th>Gateway</th><th>Event</th><th>Status</th><th>Processed</th></tr></thead>
<tbody>
@foreach($events as $event)
<tr>
<td>{{ $event->id }}</td>
<td>{{ $event->gateway }}</td>
<td>{{ $event->event_type }}</td>
<td>{{ $event->status }}</td>
<td>{{ $event->processed_at ?? '-' }}</td>
</tr>
@endforeach
</tbody></table></div><div class="box-footer">{{ $events->links() }}</div></div>
@endsection