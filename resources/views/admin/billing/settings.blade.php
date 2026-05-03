@extends('layouts.admin')

@section('title')
    Billing Settings
@endsection

@section('content-header')
    <h1>Billing <small>Settings</small></h1>
@endsection

@section('content')
<style>
    .billing-page {
        --billing-bg: #0b1220;
        --billing-card: #111827;
        --billing-card-soft: #151f31;
        --billing-border: rgba(148, 163, 184, 0.18);
        --billing-border-strong: rgba(129, 140, 248, 0.38);
        --billing-text: #e5e7eb;
        --billing-muted: #94a3b8;
        --billing-primary: #635bff;
        --billing-primary-soft: rgba(99, 91, 255, 0.14);
        --billing-danger: #ef4444;
        --billing-success: #22c55e;
        --billing-warning: #f59e0b;
        color: var(--billing-text);
    }

    .billing-shell {
        display: grid;
        grid-template-columns: 280px minmax(0, 1fr);
        gap: 22px;
    }

    .billing-hero,
    .billing-card,
    .billing-sidebar,
    .billing-summary-card {
        background: linear-gradient(180deg, rgba(17, 24, 39, 0.98), rgba(15, 23, 42, 0.98));
        border: 1px solid var(--billing-border);
        border-radius: 18px;
        box-shadow: 0 18px 48px rgba(0, 0, 0, 0.22);
    }

    .billing-hero {
        position: relative;
        overflow: hidden;
        margin-bottom: 20px;
        padding: 24px;
    }

    .billing-hero:after {
        content: '';
        position: absolute;
        top: -80px;
        right: -80px;
        width: 240px;
        height: 240px;
        border-radius: 999px;
        background: radial-gradient(circle, rgba(99, 91, 255, 0.35), rgba(99, 91, 255, 0));
        pointer-events: none;
    }

    .billing-hero-content {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
    }

    .billing-kicker {
        margin: 0 0 6px;
        color: #a5b4fc;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.18em;
        text-transform: uppercase;
    }

    .billing-title {
        margin: 0;
        color: #fff;
        font-size: 26px;
        font-weight: 800;
        letter-spacing: -0.03em;
    }

    .billing-subtitle {
        max-width: 720px;
        margin: 8px 0 0;
        color: var(--billing-muted);
        font-size: 14px;
        line-height: 1.7;
    }

    .billing-top-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .billing-sidebar {
        position: sticky;
        top: 20px;
        padding: 14px;
    }

    .billing-sidebar-title {
        margin: 5px 8px 12px;
        color: var(--billing-muted);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.16em;
        text-transform: uppercase;
    }

    .billing-nav {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .billing-nav a {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 6px;
        padding: 11px 12px;
        border-radius: 12px;
        color: #cbd5e1;
        font-weight: 700;
        transition: 160ms ease;
    }

    .billing-nav a:hover,
    .billing-nav a:focus,
    .billing-nav a.active {
        background: var(--billing-primary-soft);
        color: #fff;
        text-decoration: none;
        box-shadow: inset 0 0 0 1px var(--billing-border-strong);
    }

    .billing-nav-pill {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #334155;
    }

    .billing-nav a.active .billing-nav-pill,
    .billing-nav a:hover .billing-nav-pill {
        background: var(--billing-primary);
    }

    .billing-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    .billing-summary-card {
        padding: 16px;
    }

    .billing-summary-label {
        margin: 0;
        color: var(--billing-muted);
        font-size: 12px;
        font-weight: 700;
    }

    .billing-summary-value {
        margin: 7px 0 0;
        color: #fff;
        font-size: 20px;
        font-weight: 800;
    }

    .billing-summary-note {
        margin: 6px 0 0;
        color: #64748b;
        font-size: 12px;
    }

    .billing-card {
        overflow: hidden;
        margin-bottom: 18px;
        scroll-margin-top: 20px;
    }

    .billing-card.is-danger {
        border-color: rgba(239, 68, 68, 0.42);
        background: linear-gradient(180deg, rgba(69, 10, 10, 0.25), rgba(15, 23, 42, 0.98));
    }

    .billing-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 20px;
        border-bottom: 1px solid var(--billing-border);
        background: rgba(15, 23, 42, 0.52);
    }

    .billing-card-title {
        margin: 0;
        color: #fff;
        font-size: 16px;
        font-weight: 800;
    }

    .billing-card-description {
        margin: 5px 0 0;
        color: var(--billing-muted);
        font-size: 12px;
        line-height: 1.5;
    }

    .billing-card-body {
        padding: 20px;
    }

    .billing-card-footer {
        display: flex;
        justify-content: flex-end;
        padding: 14px 20px;
        border-top: 1px solid var(--billing-border);
        background: rgba(2, 6, 23, 0.22);
    }

    .billing-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .billing-form-grid.three {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .billing-form-group {
        margin: 0;
    }

    .billing-form-group.full {
        grid-column: 1 / -1;
    }

    .billing-form-group label:not(.billing-switch) {
        display: block;
        margin-bottom: 7px;
        color: #dbeafe;
        font-size: 13px;
        font-weight: 800;
    }

    .billing-page .form-control {
        height: 42px;
        border: 1px solid rgba(148, 163, 184, 0.24);
        border-radius: 12px;
        background: #020617;
        color: #f8fafc;
        box-shadow: none;
        transition: 150ms ease;
    }

    .billing-page .form-control:focus {
        border-color: rgba(129, 140, 248, 0.9);
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.16);
    }

    .billing-page .form-control[disabled] {
        cursor: not-allowed;
        opacity: 0.58;
        background: #0f172a;
    }

    .billing-switch-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .billing-switch {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 62px;
        margin: 0;
        padding: 13px 14px;
        border: 1px solid rgba(148, 163, 184, 0.2);
        border-radius: 14px;
        background: rgba(15, 23, 42, 0.72);
        cursor: pointer;
        transition: 150ms ease;
        user-select: none;
    }

    .billing-switch:hover {
        border-color: rgba(129, 140, 248, 0.45);
        background: rgba(30, 41, 59, 0.72);
    }

    .billing-switch input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .billing-switch-control {
        position: relative;
        flex: 0 0 46px;
        width: 46px;
        height: 26px;
        border-radius: 999px;
        background: #334155;
        box-shadow: inset 0 0 0 1px rgba(148, 163, 184, 0.32);
        transition: 180ms ease;
    }

    .billing-switch-control:after {
        content: '';
        position: absolute;
        top: 4px;
        left: 4px;
        width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #cbd5e1;
        transition: 180ms ease;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.35);
    }

    .billing-switch input:checked + .billing-switch-control {
        background: linear-gradient(135deg, #4f46e5, #8b5cf6);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.18);
    }

    .billing-switch input:checked + .billing-switch-control:after {
        left: 24px;
        background: #fff;
    }

    .billing-switch input:focus + .billing-switch-control {
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.24);
    }

    .billing-switch input:checked ~ .billing-switch-copy .billing-switch-state {
        color: var(--billing-success);
    }

    .billing-switch input:not(:checked) ~ .billing-switch-copy .billing-switch-state {
        color: #fbbf24;
    }

    .billing-switch-copy {
        min-width: 0;
    }

    .billing-switch-title {
        display: block;
        color: #f8fafc;
        font-size: 13px;
        font-weight: 800;
    }

    .billing-switch-state {
        display: block;
        margin-top: 3px;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .billing-warning-box {
        margin-bottom: 16px;
        padding: 13px 14px;
        border: 1px solid rgba(245, 158, 11, 0.38);
        border-radius: 14px;
        background: rgba(245, 158, 11, 0.12);
        color: #fcd34d;
        font-weight: 700;
    }

    .billing-page .btn {
        border-radius: 11px;
        font-weight: 800;
    }

    .billing-page .btn-primary {
        border-color: #5b55f6;
        background: linear-gradient(135deg, #5b55f6, #7c3aed);
    }

    .billing-page .btn-primary:hover,
    .billing-page .btn-primary:focus {
        border-color: #818cf8;
        background: linear-gradient(135deg, #6d67ff, #8b5cf6);
    }

    .billing-page .btn-default {
        border-color: rgba(148, 163, 184, 0.25);
        background: #111827;
        color: #e5e7eb;
    }

    .billing-page .alert {
        border: 0;
        border-radius: 14px;
        font-weight: 700;
    }

    @media (max-width: 1199px) {
        .billing-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 991px) {
        .billing-shell {
            grid-template-columns: 1fr;
        }

        .billing-sidebar {
            position: relative;
            top: 0;
        }

        .billing-hero-content {
            align-items: flex-start;
            flex-direction: column;
        }

        .billing-top-actions {
            justify-content: flex-start;
        }
    }

    @media (max-width: 767px) {
        .billing-summary-grid,
        .billing-form-grid,
        .billing-form-grid.three,
        .billing-switch-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="billing-page">
    <div id="settings-alert" class="alert" style="display:none;"></div>

    <div class="billing-shell">
        <aside>
            <div class="billing-sidebar">
                <div class="billing-sidebar-title">Sections</div>
                <ul class="billing-nav">
                    <li><a href="#general" class="active"><span>General</span><i class="billing-nav-pill"></i></a></li>
                    <li><a href="#currency"><span>Currency</span><i class="billing-nav-pill"></i></a></li>
                    <li><a href="#behavior"><span>Billing Behavior</span><i class="billing-nav-pill"></i></a></li>
                    <li><a href="#wallet"><span>Wallet</span><i class="billing-nav-pill"></i></a></li>
                    <li><a href="#invoices"><span>Invoices</span><i class="billing-nav-pill"></i></a></li>
                    <li><a href="#services"><span>Services</span><i class="billing-nav-pill"></i></a></li>
                    <li><a href="#security"><span>Security</span><i class="billing-nav-pill"></i></a></li>
                </ul>
            </div>
        </aside>

        <main>
            <div class="billing-summary-grid">
                <div class="billing-summary-card">
                    <p class="billing-summary-label">Billing</p>
                    <p class="billing-summary-value" id="summary-billing-enabled">—</p>
                    <p class="billing-summary-note">Main billing switch</p>
                </div>
                <div class="billing-summary-card">
                    <p class="billing-summary-label">Currency</p>
                    <p class="billing-summary-value" id="summary-currency">—</p>
                    <p class="billing-summary-note" id="summary-currency-lock">Format and symbol</p>
                </div>
                <div class="billing-summary-card">
                    <p class="billing-summary-label">Invoice Due</p>
                    <p class="billing-summary-value" id="summary-invoice-due">—</p>
                    <p class="billing-summary-note">Days after invoice</p>
                </div>
                <div class="billing-summary-card">
                    <p class="billing-summary-label">Security</p>
                    <p class="billing-summary-value" id="summary-security">—</p>
                    <p class="billing-summary-note">Dangerous actions</p>
                </div>
            </div>

            <section class="billing-card" id="general">
                <div class="billing-card-header">
                    <div>
                        <h3 class="billing-card-title">General</h3>
                        <p class="billing-card-description">Core visibility and billing availability controls.</p>
                    </div>
                </div>
                <div class="billing-card-body">
                    <div class="billing-switch-grid">
                        <label class="billing-switch">
                            <input type="checkbox" data-key="billing.enabled">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy">
                                <span class="billing-switch-title">Enable billing</span>
                                <span class="billing-switch-state" data-state-for="billing.enabled">Disabled</span>
                            </span>
                        </label>
                        <label class="billing-switch">
                            <input type="checkbox" data-key="billing.maintenance_mode">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy">
                                <span class="billing-switch-title">Billing maintenance mode</span>
                                <span class="billing-switch-state" data-state-for="billing.maintenance_mode">Disabled</span>
                            </span>
                        </label>
                        <label class="billing-switch">
                            <input type="checkbox" data-key="billing.store_public">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy">
                                <span class="billing-switch-title">Public store visibility</span>
                                <span class="billing-switch-state" data-state-for="billing.store_public">Disabled</span>
                            </span>
                        </label>
                    </div>
                    <div class="billing-form-grid" style="margin-top:16px;">
                        <div class="billing-form-group full">
                            <label>Invoice contact email</label>
                            <input type="email" class="form-control" data-key="billing.invoice_contact_email" placeholder="billing@example.com">
                        </div>
                    </div>
                </div>
                <div class="billing-card-footer"><button class="btn btn-primary" data-save="general">Save General</button></div>
            </section>

            <section class="billing-card" id="currency">
                <div class="billing-card-header">
                    <div>
                        <h3 class="billing-card-title">Currency</h3>
                        <p class="billing-card-description">Currency and display formatting. Lock this after financial activity starts.</p>
                    </div>
                </div>
                <div class="billing-card-body">
                    <div id="currency-lock-message" class="billing-warning-box" style="display:none;">
                        Currency is temporarily locked while open invoices or non-zero wallet balances exist. Historical paid data is preserved per invoice/transaction currency.
                    </div>
                    <div class="billing-form-grid three">
                        <div class="billing-form-group">
                            <label>Currency code</label>
                            <input type="text" class="form-control" data-key="currency.code" maxlength="8" placeholder="EUR">
                        </div>
                        <div class="billing-form-group">
                            <label>Currency symbol</label>
                            <input type="text" class="form-control" data-key="currency.symbol" maxlength="8" placeholder="€">
                        </div>
                        <div class="billing-form-group">
                            <label>Decimal precision</label>
                            <input type="number" min="0" max="4" class="form-control" data-key="currency.decimals" placeholder="2">
                        </div>
                        <div class="billing-form-group">
                            <label>Symbol position</label>
                            <select class="form-control" data-key="currency.symbol_position">
                                <option value="prefix">Prefix</option>
                                <option value="suffix">Suffix</option>
                            </select>
                        </div>
                        <div class="billing-form-group">
                            <label>Thousands separator</label>
                            <input type="text" class="form-control" data-key="currency.thousands_separator" maxlength="1" placeholder=",">
                        </div>
                        <div class="billing-form-group">
                            <label>Decimal separator</label>
                            <input type="text" class="form-control" data-key="currency.decimal_separator" maxlength="1" placeholder=".">
                        </div>
                    </div>
                </div>
                <div class="billing-card-footer"><button class="btn btn-primary" data-save="currency">Save Currency</button></div>
            </section>

            <section class="billing-card" id="behavior">
                <div class="billing-card-header">
                    <div>
                        <h3 class="billing-card-title">Billing Behavior</h3>
                        <p class="billing-card-description">Choose which billing flows customers and admins can use.</p>
                    </div>
                </div>
                <div class="billing-card-body">
                    <div class="billing-switch-grid">
                        <label class="billing-switch">
                            <input type="checkbox" data-key="behavior.credits">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy"><span class="billing-switch-title">Credits</span><span class="billing-switch-state" data-state-for="behavior.credits">Disabled</span></span>
                        </label>
                        <label class="billing-switch">
                            <input type="checkbox" data-key="behavior.invoices">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy"><span class="billing-switch-title">Invoices</span><span class="billing-switch-state" data-state-for="behavior.invoices">Disabled</span></span>
                        </label>
                        <label class="billing-switch">
                            <input type="checkbox" data-key="behavior.one_time">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy"><span class="billing-switch-title">One-time payments</span><span class="billing-switch-state" data-state-for="behavior.one_time">Disabled</span></span>
                        </label>
                        <label class="billing-switch">
                            <input type="checkbox" data-key="behavior.recurring">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy"><span class="billing-switch-title">Recurring payments</span><span class="billing-switch-state" data-state-for="behavior.recurring">Disabled</span></span>
                        </label>
                    </div>
                </div>
                <div class="billing-card-footer"><button class="btn btn-primary" data-save="behavior">Save Behavior</button></div>
            </section>

            <section class="billing-card" id="wallet">
                <div class="billing-card-header">
                    <div>
                        <h3 class="billing-card-title">Wallet</h3>
                        <p class="billing-card-description">Set top-up limits and wallet payment behavior.</p>
                    </div>
                </div>
                <div class="billing-card-body">
                    <div class="billing-form-grid three">
                        <div class="billing-form-group"><label>Minimum top-up</label><input type="number" class="form-control" data-key="wallet.min_topup" placeholder="10"></div>
                        <div class="billing-form-group"><label>Maximum top-up</label><input type="number" class="form-control" data-key="wallet.max_topup" placeholder="5000"></div>
                        <div class="billing-form-group"><label>Low-balance warning</label><input type="number" class="form-control" data-key="wallet.low_balance_warning" placeholder="5"></div>
                    </div>
                    <div class="billing-switch-grid" style="margin-top:16px;">
                        <label class="billing-switch">
                            <input type="checkbox" data-key="wallet.auto_pay">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy"><span class="billing-switch-title">Auto-pay from wallet</span><span class="billing-switch-state" data-state-for="wallet.auto_pay">Disabled</span></span>
                        </label>
                        <label class="billing-switch">
                            <input type="checkbox" data-key="wallet.allow_negative">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy"><span class="billing-switch-title">Allow negative balance</span><span class="billing-switch-state" data-state-for="wallet.allow_negative">Disabled</span></span>
                        </label>
                    </div>
                </div>
                <div class="billing-card-footer"><button class="btn btn-primary" data-save="wallet">Save Wallet</button></div>
            </section>

            <section class="billing-card" id="invoices">
                <div class="billing-card-header">
                    <div>
                        <h3 class="billing-card-title">Invoices</h3>
                        <p class="billing-card-description">Control invoice numbering, payment terms, and PDF generation.</p>
                    </div>
                </div>
                <div class="billing-card-body">
                    <div class="billing-form-grid">
                        <div class="billing-form-group"><label>Invoice prefix</label><input type="text" class="form-control" data-key="invoices.prefix" placeholder="INV"></div>
                        <div class="billing-form-group"><label>Due days</label><input type="number" class="form-control" data-key="invoices.due_days" placeholder="7"></div>
                    </div>
                    <div class="billing-switch-grid" style="margin-top:16px;">
                        <label class="billing-switch">
                            <input type="checkbox" data-key="invoices.pdf_enabled">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy"><span class="billing-switch-title">PDF invoices enabled</span><span class="billing-switch-state" data-state-for="invoices.pdf_enabled">Disabled</span></span>
                        </label>
                    </div>
                </div>
                <div class="billing-card-footer"><button class="btn btn-primary" data-save="invoices">Save Invoices</button></div>
            </section>

            <section class="billing-card" id="services">
                <div class="billing-card-header">
                    <div>
                        <h3 class="billing-card-title">Services</h3>
                        <p class="billing-card-description">Define the overdue lifecycle before suspension and termination.</p>
                    </div>
                </div>
                <div class="billing-card-body">
                    <div class="billing-form-grid three">
                        <div class="billing-form-group"><label>Grace period (days)</label><input type="number" class="form-control" data-key="services.grace_days" placeholder="3"></div>
                        <div class="billing-form-group"><label>Suspend after overdue (days)</label><input type="number" class="form-control" data-key="services.suspend_after_days" placeholder="7"></div>
                        <div class="billing-form-group"><label>Terminate after suspension (days)</label><input type="number" class="form-control" data-key="services.terminate_after_days" placeholder="14"></div>
                    </div>
                </div>
                <div class="billing-card-footer"><button class="btn btn-primary" data-save="services">Save Services</button></div>
            </section>

            <section class="billing-card is-danger" id="security">
                <div class="billing-card-header">
                    <div>
                        <h3 class="billing-card-title">Security</h3>
                        <p class="billing-card-description">Safety controls for high-risk billing actions.</p>
                    </div>
                </div>
                <div class="billing-card-body">
                    <div class="billing-switch-grid">
                        <label class="billing-switch">
                            <input type="checkbox" data-key="security.require_reason_for_dangerous_actions">
                            <span class="billing-switch-control"></span>
                            <span class="billing-switch-copy"><span class="billing-switch-title">Require reason for dangerous actions</span><span class="billing-switch-state" data-state-for="security.require_reason_for_dangerous_actions">Disabled</span></span>
                        </label>
                    </div>
                </div>
                <div class="billing-card-footer"><button class="btn btn-danger" data-save="security">Save Security</button></div>
            </section>
        </main>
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

        const ALL_SECTIONS = Object.keys(SECTION_KEYS);

        function showAlert(type, text) {
            const el = $('#settings-alert');
            el.removeClass('alert-success alert-danger alert-warning alert-info').addClass('alert-' + type).text(text).show();
            $('html, body').animate({ scrollTop: $('.billing-page').offset().top - 20 }, 180);
        }

        function setLoading(button, isLoading) {
            const btn = $(button);
            if (isLoading) {
                btn.data('original-text', btn.text());
                btn.prop('disabled', true).text('Saving...');
            } else {
                btn.prop('disabled', false).text(btn.data('original-text') || btn.text());
            }
        }

        function updateSwitchState(input) {
            const key = $(input).data('key');
            const checked = $(input).is(':checked');
            $('[data-state-for="' + key + '"]').text(checked ? 'Enabled' : 'Disabled');
        }

        function updateSummaries(settings, currencyLocked) {
            $('#summary-billing-enabled').text(settings['billing.enabled'] ? 'Enabled' : 'Disabled');
            $('#summary-currency').text((settings['currency.code'] || '—') + (settings['currency.symbol'] ? ' / ' + settings['currency.symbol'] : ''));
            $('#summary-currency-lock').text(currencyLocked ? 'Locked by open balances' : 'Editable');
            $('#summary-invoice-due').text(settings['invoices.due_days'] !== undefined && settings['invoices.due_days'] !== null ? settings['invoices.due_days'] + ' days' : '—');
            $('#summary-security').text(settings['security.require_reason_for_dangerous_actions'] ? 'Required' : 'Optional');
        }

        function applySettings(settings, currencyLocked) {
            $('[data-key]').each(function () {
                const key = $(this).data('key');
                const value = settings[key];

                if ($(this).is(':checkbox')) {
                    $(this).prop('checked', !!value);
                    updateSwitchState(this);
                } else {
                    $(this).val(value === null || value === undefined ? '' : value);
                }
            });

            if (currencyLocked) {
                $('#currency-lock-message').show();
                SECTION_KEYS.currency.forEach((k) => $('[data-key="' + k + '"]').prop('disabled', true));
                $('[data-save="currency"]').prop('disabled', true).text('Currency Locked');
            } else {
                $('#currency-lock-message').hide();
                SECTION_KEYS.currency.forEach((k) => $('[data-key="' + k + '"]').prop('disabled', false));
                $('[data-save="currency"]').prop('disabled', false).text('Save Currency');
            }

            updateSummaries(settings, currencyLocked);
        }

        function collect(section) {
            const settings = {};
            SECTION_KEYS[section].forEach((key) => {
                const input = $('[data-key="' + key + '"]');
                if (input.is(':checkbox')) {
                    settings[key] = input.is(':checked');
                } else if (input.attr('type') === 'number') {
                    settings[key] = input.val() === '' ? null : Number(input.val());
                } else {
                    settings[key] = input.val();
                }
            });

            return settings;
        }

        function collectMany(sections) {
            return sections.reduce((payload, section) => {
                return Object.assign(payload, collect(section));
            }, {});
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

        function saveSettings(settings, button) {
            setLoading(button, true);

            $.ajax({
                method: 'PATCH',
                url: BILLING_SETTINGS_ENDPOINT,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify({ settings }),
            }).done(() => {
                showAlert('success', 'Billing settings saved.');
                loadSettings();
            }).fail((jqXHR) => {
                const error = jqXHR?.responseJSON?.error || jqXHR?.responseJSON?.message || 'Failed to save billing settings.';
                showAlert('danger', error);
            }).always(() => {
                setLoading(button, false);
            });
        }

        $(document).ready(function () {
            loadSettings();

            $(document).on('change', '[data-key]:checkbox', function () {
                updateSwitchState(this);
            });

            $('.billing-nav a').on('click', function () {
                $('.billing-nav a').removeClass('active');
                $(this).addClass('active');
            });

            $(window).on('scroll', function () {
                const scrollTop = $(window).scrollTop() || 0;
                $('.billing-card').each(function () {
                    const top = $(this).offset().top - 120;
                    const bottom = top + $(this).outerHeight();
                    if (scrollTop >= top && scrollTop < bottom) {
                        $('.billing-nav a').removeClass('active');
                        $('.billing-nav a[href="#' + $(this).attr('id') + '"]').addClass('active');
                    }
                });
            });

            $('#save-all-settings').click(function (event) {
                event.preventDefault();
                saveSettings(collectMany(ALL_SECTIONS), this);
            });

            $('[data-save]').click(function (event) {
                event.preventDefault();
                const section = $(this).data('save');
                saveSettings(collect(section), this);
            });
        });
    </script>
@endsection
