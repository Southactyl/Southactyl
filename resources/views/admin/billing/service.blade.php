@extends('layouts.admin')

@section('title')
    Billing Service #{{ $service->id }}
@endsection

@section('content-header')
    <h1>Billing<small>Service #{{ $service->id }}</small></h1>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="box box-primary">
            <div class="box-header with-border"><h3 class="box-title">Details</h3></div>
            <div class="box-body">
                <p><strong>User:</strong> {{ optional($service->user)->email }}</p>
                <p><strong>Product:</strong> {{ optional($service->product)->name }}</p>
                <p><strong>Status:</strong> {{ $service->status }}</p>
                <p><strong>Server ID:</strong> {{ $service->server_id ?? '-' }}</p>
                <p><strong>Next Due:</strong> {{ $service->next_due_at ?? '-' }}</p>
                <p><strong>Activated:</strong> {{ $service->activated_at ?? '-' }}</p>
                <p><strong>Suspended:</strong> {{ $service->suspended_at ?? '-' }}</p>
                <p><strong>Terminated:</strong> {{ $service->terminated_at ?? '-' }}</p>
            </div>
        </div>
        <div class="box box-danger">
            <div class="box-header with-border"><h3 class="box-title">Provisioning Error</h3></div>
            <div class="box-body">
                <pre style="white-space:pre-wrap;">{{ data_get($service->meta, 'provisioning_error', 'No provisioning error.') }}</pre>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="box box-warning">
            <div class="box-header with-border"><h3 class="box-title">Actions</h3></div>
            <div class="box-body">
                <div class="form-group">
                    <label>Reason (required)</label>
                    <input id="reason" class="form-control" />
                </div>
                <div class="form-group">
                    <label>Attach Existing Server ID</label>
                    <input id="server_id" type="number" class="form-control" />
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button class="btn btn-warning btn-sm" data-action="suspend">Suspend</button>
                    <button class="btn btn-success btn-sm" data-action="unsuspend">Unsuspend</button>
                    <button class="btn btn-danger btn-sm" data-action="terminate">Terminate</button>
                    <button class="btn btn-primary btn-sm" data-action="retry-provisioning">Retry Provision</button>
                    <button class="btn btn-default btn-sm" data-action="attach-server">Attach Server</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        function runServiceAction(action, payload = {}) {
            const reason = $('#reason').val();
            if (!reason) return alert('Reason is required.');
            $.ajax({
                method: 'POST',
                url: '/api/application/billing/services/{{ $service->id }}/' + action,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify(Object.assign({ reason }, payload)),
            }).done(() => window.location.reload()).fail((xhr) => alert(xhr?.responseJSON?.message || 'Action failed.'));
        }
        $(document).on('click', '[data-action="suspend"]', () => runServiceAction('suspend'));
        $(document).on('click', '[data-action="unsuspend"]', () => runServiceAction('unsuspend'));
        $(document).on('click', '[data-action="terminate"]', () => runServiceAction('terminate'));
        $(document).on('click', '[data-action="retry-provisioning"]', () => runServiceAction('retry-provisioning'));
        $(document).on('click', '[data-action="attach-server"]', () => {
            const serverId = Number($('#server_id').val() || 0);
            if (serverId <= 0) return alert('Valid server ID required.');
            runServiceAction('attach-server', { server_id: serverId });
        });
    </script>
@endsection
