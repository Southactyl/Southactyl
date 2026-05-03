@extends('layouts.admin')

@section('title')
    Billing Settings
@endsection

@section('content-header')
    <h1>Billing<small>Settings</small></h1>
@endsection

@section('content')
<div class="row">
    <div class="col-md-3">
        <div class="box box-default">
            <div class="box-header with-border"><h3 class="box-title">Sections</h3></div>
            <div class="box-body">
                <ul class="nav nav-pills nav-stacked">
                    <li><a href="#general">General</a></li>
                    <li><a href="#currency">Currency</a></li>
                    <li><a href="#behavior">Billing Behavior</a></li>
                    <li><a href="#wallet">Wallet</a></li>
                    <li><a href="#invoices">Invoices</a></li>
                    <li><a href="#services">Services</a></li>
                    <li><a href="#security">Security</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-md-9">
        <div id="settings-alert" class="alert" style="display:none;"></div>

        <div class="box box-primary" id="general">
            <div class="box-header with-border"><h3 class="box-title">General</h3></div>
            <div class="box-body">
                <div class="checkbox"><label><input type="checkbox" data-key="billing.enabled"> Enable billing</label></div>
                <div class="checkbox"><label><input type="checkbox" data-key="billing.maintenance_mode"> Billing maintenance mode</label></div>
                <div class="checkbox"><label><input type="checkbox" data-key="billing.store_public"> Public store visibility</label></div>
                <div class="form-group">
                    <label>Invoice contact email</label>
                    <input type="email" class="form-control" data-key="billing.invoice_contact_email">
                </div>
            </div>
            <div class="box-footer"><button class="btn btn-primary" data-save="general">Save General</button></div>
        </div>

        <div class="box box-primary" id="currency">
            <div class="box-header with-border"><h3 class="box-title">Currency</h3></div>
            <div class="box-body">
                <div id="currency-lock-message" class="alert alert-warning" style="display:none;">
                    Currency is locked because financial activity exists.
                </div>
                <div class="form-group">
                    <label>Currency code</label>
                    <input type="text" class="form-control" data-key="currency.code" maxlength="8">
                </div>
                <div class="form-group">
                    <label>Currency symbol</label>
                    <input type="text" class="form-control" data-key="currency.symbol" maxlength="8">
                </div>
                <div class="form-group">
                    <label>Decimal precision</label>
                    <input type="number" min="0" max="4" class="form-control" data-key="currency.decimals">
                </div>
                <div class="form-group">
                    <label>Symbol position</label>
                    <select class="form-control" data-key="currency.symbol_position">
                        <option value="prefix">Prefix</option>
                        <option value="suffix">Suffix</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Thousands separator</label>
                    <input type="text" class="form-control" data-key="currency.thousands_separator" maxlength="1">
                </div>
                <div class="form-group">
                    <label>Decimal separator</label>
                    <input type="text" class="form-control" data-key="currency.decimal_separator" maxlength="1">
                </div>
            </div>
            <div class="box-footer"><button class="btn btn-primary" data-save="currency">Save Currency</button></div>
        </div>

        <div class="box box-primary" id="behavior">
            <div class="box-header with-border"><h3 class="box-title">Billing Behavior</h3></div>
            <div class="box-body">
                <div class="checkbox"><label><input type="checkbox" data-key="behavior.credits"> Credits</label></div>
                <div class="checkbox"><label><input type="checkbox" data-key="behavior.invoices"> Invoices</label></div>
                <div class="checkbox"><label><input type="checkbox" data-key="behavior.one_time"> One-time payments</label></div>
                <div class="checkbox"><label><input type="checkbox" data-key="behavior.recurring"> Recurring payments</label></div>
            </div>
            <div class="box-footer"><button class="btn btn-primary" data-save="behavior">Save Behavior</button></div>
        </div>

        <div class="box box-primary" id="wallet">
            <div class="box-header with-border"><h3 class="box-title">Wallet</h3></div>
            <div class="box-body">
                <div class="form-group"><label>Minimum top-up</label><input type="number" class="form-control" data-key="wallet.min_topup"></div>
                <div class="form-group"><label>Maximum top-up</label><input type="number" class="form-control" data-key="wallet.max_topup"></div>
                <div class="form-group"><label>Low-balance warning</label><input type="number" class="form-control" data-key="wallet.low_balance_warning"></div>
                <div class="checkbox"><label><input type="checkbox" data-key="wallet.auto_pay"> Auto-pay from wallet</label></div>
                <div class="checkbox"><label><input type="checkbox" data-key="wallet.allow_negative"> Allow negative balance</label></div>
            </div>
            <div class="box-footer"><button class="btn btn-primary" data-save="wallet">Save Wallet</button></div>
        </div>

        <div class="box box-primary" id="invoices">
            <div class="box-header with-border"><h3 class="box-title">Invoices</h3></div>
            <div class="box-body">
                <div class="form-group"><label>Invoice prefix</label><input type="text" class="form-control" data-key="invoices.prefix"></div>
                <div class="form-group"><label>Due days</label><input type="number" class="form-control" data-key="invoices.due_days"></div>
                <div class="checkbox"><label><input type="checkbox" data-key="invoices.pdf_enabled"> PDF invoices enabled</label></div>
            </div>
            <div class="box-footer"><button class="btn btn-primary" data-save="invoices">Save Invoices</button></div>
        </div>

        <div class="box box-primary" id="services">
            <div class="box-header with-border"><h3 class="box-title">Services</h3></div>
            <div class="box-body">
                <div class="form-group"><label>Grace period (days)</label><input type="number" class="form-control" data-key="services.grace_days"></div>
                <div class="form-group"><label>Suspend after overdue (days)</label><input type="number" class="form-control" data-key="services.suspend_after_days"></div>
                <div class="form-group"><label>Terminate after suspension (days)</label><input type="number" class="form-control" data-key="services.terminate_after_days"></div>
            </div>
            <div class="box-footer"><button class="btn btn-primary" data-save="services">Save Services</button></div>
        </div>

        <div class="box box-danger" id="security">
            <div class="box-header with-border"><h3 class="box-title">Security</h3></div>
            <div class="box-body">
                <div class="checkbox"><label><input type="checkbox" data-key="security.require_reason_for_dangerous_actions"> Require reason for dangerous actions</label></div>
            </div>
            <div class="box-footer"><button class="btn btn-danger" data-save="security">Save Security</button></div>
        </div>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        const BILLING_SETTINGS_ENDPOINT = '/api/application/billing/settings';
        const SECTION_KEYS = {
            general: ['billing.enabled', 'billing.maintenance_mode', 'billing.store_public', 'billing.invoice_contact_email'],
            currency: ['currency.code', 'currency.symbol', 'currency.decimals', 'currency.symbol_position', 'currency.thousands_separator', 'currency.decimal_separator'],
            behavior: ['behavior.credits', 'behavior.invoices', 'behavior.one_time', 'behavior.recurring'],
            wallet: ['wallet.min_topup', 'wallet.max_topup', 'wallet.low_balance_warning', 'wallet.auto_pay', 'wallet.allow_negative'],
            invoices: ['invoices.prefix', 'invoices.due_days', 'invoices.pdf_enabled'],
            services: ['services.grace_days', 'services.suspend_after_days', 'services.terminate_after_days'],
            security: ['security.require_reason_for_dangerous_actions'],
        };

        function showAlert(type, text) {
            const el = $('#settings-alert');
            el.removeClass('alert-success alert-danger alert-warning').addClass('alert-' + type).text(text).show();
        }

        function applySettings(settings, currencyLocked) {
            $('[data-key]').each(function () {
                const key = $(this).data('key');
                const value = settings[key];
                if ($(this).is(':checkbox')) {
                    $(this).prop('checked', !!value);
                } else {
                    $(this).val(value === null || value === undefined ? '' : value);
                }
            });

            if (currencyLocked) {
                $('#currency-lock-message').show();
                SECTION_KEYS.currency.forEach((k) => $('[data-key="' + k + '"]').prop('disabled', true));
                $('[data-save="currency"]').prop('disabled', true);
            } else {
                $('#currency-lock-message').hide();
                SECTION_KEYS.currency.forEach((k) => $('[data-key="' + k + '"]').prop('disabled', false));
                $('[data-save="currency"]').prop('disabled', false);
            }
        }

        function collect(section) {
            const settings = {};
            SECTION_KEYS[section].forEach((key) => {
                const input = $('[data-key="' + key + '"]');
                if (input.is(':checkbox')) {
                    settings[key] = input.is(':checked');
                } else if (input.attr('type') === 'number') {
                    settings[key] = Number(input.val() || 0);
                } else {
                    settings[key] = input.val();
                }
            });

            return settings;
        }

        function loadSettings() {
            $.ajax({
                method: 'GET',
                url: BILLING_SETTINGS_ENDPOINT,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            }).done((res) => {
                applySettings(res.data.settings || {}, !!res.data.currency_locked);
            }).fail(() => {
                showAlert('danger', 'Failed to load billing settings.');
            });
        }

        $(document).ready(function () {
            loadSettings();

            $('[data-save]').click(function (event) {
                event.preventDefault();
                const section = $(this).data('save');
                const payload = { settings: collect(section) };
                $.ajax({
                    method: 'PATCH',
                    url: BILLING_SETTINGS_ENDPOINT,
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    contentType: 'application/json',
                    data: JSON.stringify(payload),
                }).done(() => {
                    showAlert('success', 'Billing settings saved.');
                    loadSettings();
                }).fail((jqXHR) => {
                    const error = jqXHR?.responseJSON?.error || jqXHR?.responseJSON?.message || 'Failed to save billing settings.';
                    showAlert('danger', error);
                });
            });
        });
    </script>
@endsection
