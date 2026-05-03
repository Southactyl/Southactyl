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
<thead><tr><th>ID</th><th>Gateway</th><th>Event</th><th>Status</th><th>Processed</th><th>Error</th><th>Actions</th></tr></thead>
<tbody>
@foreach($events as $event)
<tr>
<td><a href="{{ route('admin.billing.webhooks.view', $event->id) }}">{{ $event->id }}</a></td>
<td>{{ $event->gateway }}</td>
<td>{{ $event->event_type }}</td>
<td>{{ $event->status }}</td>
<td>{{ $event->processed_at ?? '-' }}</td>
<td>{{ $event->error_message ?? '-' }}</td>
<td>
    <button class="btn btn-xs btn-primary" data-action="retry-webhook" data-id="{{ $event->id }}">Retry</button>
</td>
</tr>
@endforeach
</tbody></table></div><div class="box-footer">{{ $events->links() }}</div></div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $(document).on('click', '[data-action="retry-webhook"]', function () {
            const id = $(this).data('id');
            const reason = prompt('Reason for retry (required):', '');
            if (!reason) return alert('Reason is required.');
            $.ajax({
                method: 'POST',
                url: '/api/application/billing/webhooks/' + id + '/retry',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify({ reason }),
            }).done(() => window.location.reload()).fail((xhr) => alert(xhr?.responseJSON?.message || 'Retry failed.'));
        });
    </script>
@endsection
