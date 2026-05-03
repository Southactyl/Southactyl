@extends('layouts.admin')

@section('title')
    Billing Invoices
@endsection

@section('content-header')
    <h1>Billing<small>Invoices</small></h1>
@endsection

@section('content')
<div class="box">
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover">
            <thead><tr><th>#</th><th>User</th><th>Status</th><th>Total</th><th>Due</th><th>Actions</th></tr></thead>
            <tbody>
            @foreach($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->invoice_number }}</td>
                    <td>{{ optional($invoice->user)->email }}</td>
                    <td>{{ $invoice->status }}</td>
                    <td>{{ $invoice->total }}</td>
                    <td>{{ $invoice->amount_due }}</td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button class="btn btn-xs btn-success" data-action="mark-paid" data-id="{{ $invoice->id }}" data-due="{{ $invoice->amount_due }}">Mark Paid</button>
                            <button class="btn btn-xs btn-danger" data-action="void" data-id="{{ $invoice->id }}">Void</button>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="box-footer">{{ $invoices->links() }}</div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $(document).on('click', '[data-action="mark-paid"]', function () {
            const id = $(this).data('id');
            const due = Number($(this).data('due') || 0);
            const amount = prompt('Amount to mark paid (minor units):', String(due > 0 ? due : 0));
            if (amount === null) return;
            const reference = prompt('Reference (optional):', '') ?? '';
            const reason = prompt('Reason (required):', '');
            if (!reason) return alert('Reason is required.');
            $.ajax({
                method: 'POST',
                url: '/api/application/billing/invoices/' + id + '/mark-paid',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify({ amount: Number(amount), reference, reason }),
            }).done(() => window.location.reload()).fail((xhr) => alert(xhr?.responseJSON?.message || 'Mark paid failed.'));
        });

        $(document).on('click', '[data-action="void"]', function () {
            const id = $(this).data('id');
            const reason = prompt('Reason for void (required):', '');
            if (!reason) return alert('Reason is required.');
            $.ajax({
                method: 'POST',
                url: '/api/application/billing/invoices/' + id + '/void',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify({ reason }),
            }).done(() => window.location.reload()).fail((xhr) => alert(xhr?.responseJSON?.message || 'Void failed.'));
        });
    </script>
@endsection
