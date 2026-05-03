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
<thead><tr><th>ID</th><th>User</th><th>Product</th><th>Status</th><th>Server</th><th>Next Due</th><th>Error</th><th>Actions</th></tr></thead>
<tbody>
@foreach($services as $service)
<tr>
<td><a href="{{ route('admin.billing.services.view', $service->id) }}">{{ $service->id }}</a></td>
<td>{{ optional($service->user)->email }}</td>
<td>{{ optional($service->product)->name }}</td>
<td>{{ $service->status }}</td>
<td>{{ $service->server_id ?? '-' }}</td>
<td>{{ $service->next_due_at ?? '-' }}</td>
<td>{{ data_get($service->meta, 'provisioning_error', '-') }}</td>
<td>
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <button class="btn btn-xs btn-warning" data-action="suspend" data-id="{{ $service->id }}">Suspend</button>
        <button class="btn btn-xs btn-success" data-action="unsuspend" data-id="{{ $service->id }}">Unsuspend</button>
        <button class="btn btn-xs btn-danger" data-action="terminate" data-id="{{ $service->id }}">Terminate</button>
        <button class="btn btn-xs btn-primary" data-action="retry-prov" data-id="{{ $service->id }}">Retry Provision</button>
        <button class="btn btn-xs btn-default" data-action="attach-server" data-id="{{ $service->id }}">Attach Server</button>
    </div>
</td>
</tr>
@endforeach
</tbody></table></div><div class="box-footer">{{ $services->links() }}</div></div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        function serviceAction(id, action, extra = {}) {
            const reason = prompt('Reason (required):', '');
            if (!reason) return alert('Reason is required.');
            const payload = Object.assign({ reason }, extra);
            $.ajax({
                method: 'POST',
                url: '/api/application/billing/services/' + id + '/' + action,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify(payload),
            }).done(() => window.location.reload()).fail((xhr) => alert(xhr?.responseJSON?.message || 'Action failed.'));
        }

        $(document).on('click', '[data-action="suspend"]', function () {
            serviceAction($(this).data('id'), 'suspend');
        });
        $(document).on('click', '[data-action="unsuspend"]', function () {
            serviceAction($(this).data('id'), 'unsuspend');
        });
        $(document).on('click', '[data-action="terminate"]', function () {
            serviceAction($(this).data('id'), 'terminate');
        });
        $(document).on('click', '[data-action="retry-prov"]', function () {
            serviceAction($(this).data('id'), 'retry-provisioning');
        });
        $(document).on('click', '[data-action="attach-server"]', function () {
            const id = $(this).data('id');
            const serverId = prompt('Server ID to attach:', '');
            if (!serverId) return;
            serviceAction(id, 'attach-server', { server_id: Number(serverId) });
        });
    </script>
@endsection
