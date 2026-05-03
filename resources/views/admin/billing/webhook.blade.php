@extends('layouts.admin')

@section('title')
    Billing Webhook #{{ $event->id }}
@endsection

@section('content-header')
    <h1>Billing<small>Webhook #{{ $event->id }}</small></h1>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="box box-primary">
            <div class="box-header with-border"><h3 class="box-title">Event Details</h3></div>
            <div class="box-body">
                <p><strong>Gateway:</strong> {{ $event->gateway }}</p>
                <p><strong>Event ID:</strong> {{ $event->event_id }}</p>
                <p><strong>Type:</strong> {{ $event->event_type ?? '-' }}</p>
                <p><strong>Status:</strong> {{ $event->status }}</p>
                <p><strong>Received:</strong> {{ $event->created_at }}</p>
                <p><strong>Processed:</strong> {{ $event->processed_at ?? '-' }}</p>
                <p><strong>Error:</strong> {{ $event->error_message ?? '-' }}</p>
            </div>
        </div>
        <div class="box box-default">
            <div class="box-header with-border"><h3 class="box-title">Payload</h3></div>
            <div class="box-body">
                <pre style="white-space:pre-wrap;max-height:480px;overflow:auto;">{{ $prettyPayload }}</pre>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="box box-warning">
            <div class="box-header with-border"><h3 class="box-title">Retry Processing</h3></div>
            <div class="box-body">
                <div class="form-group">
                    <label>Reason (required)</label>
                    <input id="reason" class="form-control" />
                </div>
                <button class="btn btn-primary btn-sm" id="retry">Retry Webhook</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $('#retry').on('click', function () {
            const reason = $('#reason').val();
            if (!reason) return alert('Reason is required.');
            $.ajax({
                method: 'POST',
                url: '/api/application/billing/webhooks/{{ $event->id }}/retry',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify({ reason }),
            }).done(() => window.location.reload()).fail((xhr) => alert(xhr?.responseJSON?.message || 'Retry failed.'));
        });
    </script>
@endsection
