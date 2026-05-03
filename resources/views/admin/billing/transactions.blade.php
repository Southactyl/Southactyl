@extends('layouts.admin')

@section('title')
    Billing Transactions
@endsection

@section('content-header')
    <h1>Billing<small>Transactions</small></h1>
@endsection

@section('content')
<div class="box"><div class="box-body table-responsive no-padding">
<table class="table table-hover">
<thead><tr><th>ID</th><th>Invoice</th><th>Type</th><th>Status</th><th>Amount</th><th>Gateway</th><th>Actions</th></tr></thead>
<tbody>
@foreach($transactions as $tx)
<tr>
<td>{{ $tx->id }}</td>
<td>{{ optional($tx->invoice)->invoice_number ?? '-' }}</td>
<td>{{ $tx->type }}</td>
<td>{{ $tx->status }}</td>
<td>{{ $tx->amount }} {{ $tx->currency }}</td>
<td>{{ $tx->gateway ?? '-' }}</td>
<td>
    @if($tx->type === 'payment' && $tx->status === 'succeeded')
        <button class="btn btn-xs btn-warning" data-action="refund" data-id="{{ $tx->id }}" data-amount="{{ $tx->amount }}">Refund</button>
    @else
        -
    @endif
</td>
</tr>
@endforeach
</tbody></table></div><div class="box-footer">{{ $transactions->links() }}</div></div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $(document).on('click', '[data-action="refund"]', function () {
            const id = $(this).data('id');
            const max = Number($(this).data('amount') || 0);
            const amount = prompt('Refund amount (minor units, max ' + max + '):', String(max));
            if (amount === null) return;
            const reason = prompt('Reason for refund (required):', '');
            if (!reason) return alert('Reason is required.');

            $.ajax({
                method: 'POST',
                url: '/api/application/billing/transactions/' + id + '/refund',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify({ amount: Number(amount), reason }),
            }).done(() => window.location.reload()).fail((xhr) => alert(xhr?.responseJSON?.message || 'Refund failed.'));
        });
    </script>
@endsection
