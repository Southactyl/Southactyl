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
            <thead><tr><th>ID</th><th>User</th><th>Currency</th><th>Balance</th><th>Locked</th></tr></thead>
            <tbody>
            @foreach($wallets as $wallet)
                <tr>
                    <td>{{ $wallet->id }}</td>
                    <td>{{ optional($wallet->user)->email }}</td>
                    <td>{{ $wallet->currency }}</td>
                    <td>{{ $wallet->balance }}</td>
                    <td>{{ $wallet->locked_balance }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="box-footer">{{ $wallets->links() }}</div>
</div>
@endsection