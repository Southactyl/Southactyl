@extends('layouts.admin')

@section('title')
    Billing Gateways
@endsection

@section('content-header')
    <h1>Billing<small>Gateways</small></h1>
@endsection

@section('content')
<div class="box"><div class="box-body table-responsive no-padding">
<table class="table table-hover">
<thead><tr><th>Driver</th><th>Enabled</th><th>Mode</th><th>Last Webhook</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
@foreach($gateways as $gateway)
<tr>
<td>{{ $gateway->driver }}</td>
<td>{{ $gateway->is_enabled ? 'yes' : 'no' }}</td>
<td>{{ $gateway->is_test_mode ? 'test' : 'live' }}</td>
<td>{{ $gateway->last_webhook_at ?? '-' }}</td>
<td>{{ $gateway->last_webhook_status ?? '-' }}</td>
<td>
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <button class="btn btn-xs btn-primary" data-action="toggle-enabled" data-id="{{ $gateway->id }}" data-enabled="{{ $gateway->is_enabled ? 1 : 0 }}">
            {{ $gateway->is_enabled ? 'Disable' : 'Enable' }}
        </button>
        <button class="btn btn-xs btn-default" data-action="toggle-mode" data-id="{{ $gateway->id }}" data-test="{{ $gateway->is_test_mode ? 1 : 0 }}">
            Switch to {{ $gateway->is_test_mode ? 'Live' : 'Test' }}
        </button>
    </div>
</td>
</tr>
@endforeach
</tbody></table></div><div class="box-footer">{{ $gateways->links() }}</div></div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        function updateGateway(id, payload) {
            const reason = prompt('Reason (required):', '');
            if (!reason) return alert('Reason is required.');
            payload.reason = reason;
            $.ajax({
                method: 'PATCH',
                url: '/api/application/billing/gateways/' + id,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify(payload),
            }).done(() => window.location.reload()).fail((xhr) => alert(xhr?.responseJSON?.message || 'Gateway update failed.'));
        }
        $(document).on('click', '[data-action="toggle-enabled"]', function () {
            const id = $(this).data('id');
            const enabled = Number($(this).data('enabled')) === 1;
            updateGateway(id, { is_enabled: !enabled });
        });
        $(document).on('click', '[data-action="toggle-mode"]', function () {
            const id = $(this).data('id');
            const test = Number($(this).data('test')) === 1;
            updateGateway(id, { is_test_mode: !test });
        });
    </script>
@endsection
