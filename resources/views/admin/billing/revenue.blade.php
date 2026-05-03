@extends('layouts.admin')

@section('title')
    Billing Revenue
@endsection

@section('content-header')
    <h1>Billing<small>Revenue</small></h1>
@endsection

@section('content')
<div class="box box-default">
    <div class="box-body">
        <div class="row">
            <div class="col-md-3">
                <label>From</label>
                <input id="rev-from" type="date" class="form-control" />
            </div>
            <div class="col-md-3">
                <label>To</label>
                <input id="rev-to" type="date" class="form-control" />
            </div>
            <div class="col-md-6" style="padding-top:25px;">
                <button id="rev-refresh" class="btn btn-primary btn-sm">Refresh</button>
                <button id="rev-last30" class="btn btn-default btn-sm">Last 30 Days</button>
                <a id="rev-export" class="btn btn-success btn-sm" href="#">Export CSV</a>
            </div>
        </div>
    </div>
</div>
<div class="row">
<div class="col-md-3"><div class="box box-primary"><div class="box-body"><strong>Gross Revenue</strong><div id="metric-gross">{{ $gross }}</div></div></div></div>
<div class="col-md-3"><div class="box box-success"><div class="box-body"><strong>Net Revenue</strong><div id="metric-net">{{ $net }}</div></div></div></div>
<div class="col-md-3"><div class="box box-warning"><div class="box-body"><strong>Refunds</strong><div id="metric-refunds">{{ $refunds }}</div></div></div></div>
<div class="col-md-3"><div class="box box-danger"><div class="box-body"><strong>Wallet Liability</strong><div id="metric-wallet">{{ $walletLiability }}</div></div></div></div>
</div>
<div class="row">
<div class="col-md-3"><div class="box box-default"><div class="box-body"><strong>MRR</strong><div id="metric-mrr">-</div></div></div></div>
<div class="col-md-3"><div class="box box-default"><div class="box-body"><strong>ARR</strong><div id="metric-arr">-</div></div></div></div>
<div class="col-md-3"><div class="box box-default"><div class="box-body"><strong>Fees</strong><div id="metric-fees">-</div></div></div></div>
<div class="col-md-3"><div class="box box-default"><div class="box-body"><strong>Pending Revenue</strong><div id="metric-pending">-</div></div></div></div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        function ymd(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function queryString(from, to) {
            const params = new URLSearchParams();
            if (from) params.set('from', from);
            if (to) params.set('to', to);
            const qs = params.toString();
            return qs ? `?${qs}` : '';
        }

        function applyMetrics(data) {
            $('#metric-gross').text(data.gross_revenue ?? 0);
            $('#metric-net').text(data.net_revenue ?? 0);
            $('#metric-refunds').text(data.refunds ?? 0);
            $('#metric-wallet').text(data.wallet_liabilities ?? 0);
            $('#metric-mrr').text(data.mrr ?? 0);
            $('#metric-arr').text(data.arr ?? 0);
            $('#metric-fees').text(data.fees ?? 0);
            $('#metric-pending').text(data.pending_revenue ?? 0);
        }

        function refreshRevenue() {
            const from = $('#rev-from').val();
            const to = $('#rev-to').val();
            const qs = queryString(from, to);
            $('#rev-export').attr('href', '/api/application/billing/revenue/export' + qs);

            $.ajax({
                method: 'GET',
                url: '/api/application/billing/revenue/metrics' + qs,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            }).done((res) => {
                applyMetrics(res.data || {});
            }).fail(() => {
                alert('Failed to load revenue metrics.');
            });
        }

        $(document).ready(function () {
            const to = new Date();
            const from = new Date();
            from.setDate(to.getDate() - 30);
            $('#rev-from').val(ymd(from));
            $('#rev-to').val(ymd(to));
            refreshRevenue();

            $('#rev-refresh').on('click', refreshRevenue);
            $('#rev-last30').on('click', function () {
                const now = new Date();
                const start = new Date();
                start.setDate(now.getDate() - 30);
                $('#rev-from').val(ymd(start));
                $('#rev-to').val(ymd(now));
                refreshRevenue();
            });
        });
    </script>
@endsection
