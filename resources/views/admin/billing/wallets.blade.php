@extends('layouts.admin')

@section('title')
    Billing Wallets
@endsection

@section('content-header')
    <h1>Billing<small>Wallets</small></h1>
@endsection

@section('content')
<div class="box">
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>User</th><th>Currency</th><th>Balance</th><th>Locked</th><th>Actions</th></tr></thead>
            <tbody>
            @foreach($wallets as $wallet)
                <tr>
                    <td>{{ $wallet->id }}</td>
                    <td>{{ optional($wallet->user)->email }}</td>
                    <td>{{ $wallet->currency }}</td>
                    <td>{{ $wallet->balance }}</td>
                    <td>{{ $wallet->locked_balance }}</td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button class="btn btn-xs btn-success" data-action="wallet-credit" data-id="{{ $wallet->id }}">Credit</button>
                            <button class="btn btn-xs btn-danger" data-action="wallet-debit" data-id="{{ $wallet->id }}">Debit</button>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="box-footer">{{ $wallets->links() }}</div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        function walletAction(id, action) {
            const amount = prompt('Amount (minor units):', '');
            if (!amount) return;
            const reason = prompt('Reason (required):', '');
            if (!reason) return alert('Reason is required.');
            $.ajax({
                method: 'POST',
                url: '/api/application/billing/wallets/' + id + '/' + action,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify({ amount: Number(amount), reason }),
            }).done(() => window.location.reload()).fail((xhr) => alert(xhr?.responseJSON?.message || 'Wallet action failed.'));
        }
        $(document).on('click', '[data-action="wallet-credit"]', function () {
            walletAction($(this).data('id'), 'credit');
        });
        $(document).on('click', '[data-action="wallet-debit"]', function () {
            walletAction($(this).data('id'), 'debit');
        });
    </script>
@endsection
