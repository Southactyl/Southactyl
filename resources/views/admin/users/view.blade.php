@extends('layouts.admin')

@section('title')
    Manage User: {{ $user->username }}
@endsection

@section('content-header')
    <h1>{{ $user->name_first }} {{ $user->name_last}}<small>{{ $user->username }}</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.users') }}">Users</a></li>
        <li class="active">{{ $user->username }}</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <form action="{{ route('admin.users.view', $user->id) }}" method="post">
        <div class="col-md-6">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Identity</h3>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="email" class="control-label">Email</label>
                        <div>
                            <input type="email" name="email" value="{{ $user->email }}" class="form-control form-autocomplete-stop">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="registered" class="control-label">Username</label>
                        <div>
                            <input type="text" name="username" value="{{ $user->username }}" class="form-control form-autocomplete-stop">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="registered" class="control-label">Client First Name</label>
                        <div>
                            <input type="text" name="name_first" value="{{ $user->name_first }}" class="form-control form-autocomplete-stop">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="registered" class="control-label">Client Last Name</label>
                        <div>
                            <input type="text" name="name_last" value="{{ $user->name_last }}" class="form-control form-autocomplete-stop">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label">Default Language</label>
                        <div>
                            <select name="language" class="form-control">
                                @foreach($languages as $key => $value)
                                    <option value="{{ $key }}" @if($user->language === $key) selected @endif>{{ $value }}</option>
                                @endforeach
                            </select>
                            <p class="text-muted"><small>The default language to use when rendering the Panel for this user.</small></p>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    {!! csrf_field() !!}
                    {!! method_field('PATCH') !!}
                    <input type="submit" value="Update User" class="btn btn-primary btn-sm">
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Password</h3>
                </div>
                <div class="box-body">
                    <div class="alert alert-success" style="display:none;margin-bottom:10px;" id="gen_pass"></div>
                    <div class="form-group no-margin-bottom">
                        <label for="password" class="control-label">Password <span class="field-optional"></span></label>
                        <div>
                            <input type="password" id="password" name="password" class="form-control form-autocomplete-stop">
                            <p class="text-muted small">Leave blank to keep this user's password the same. User will not receive any notification if password is changed.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Permissions</h3>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="root_admin" class="control-label">Administrator</label>
                        <div>
                            <select name="root_admin" class="form-control">
                                <option value="0">@lang('strings.no')</option>
                                <option value="1" {{ $user->root_admin ? 'selected="selected"' : '' }}>@lang('strings.yes')</option>
                            </select>
                            <p class="text-muted"><small>Setting this to 'Yes' gives a user full administrative access.</small></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <div class="col-xs-12">
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Billing Profile</h3>
            </div>
            <form action="{{ route('admin.users.billing-profile.update', $user->id) }}" method="POST">
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label">Contact First Name</label>
                                <input type="text" name="contact_first_name" class="form-control" value="{{ old('contact_first_name', $billingProfile?->meta['contact_first_name'] ?? $user->name_first) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label">Contact Last Name</label>
                                <input type="text" name="contact_last_name" class="form-control" value="{{ old('contact_last_name', $billingProfile?->meta['contact_last_name'] ?? $user->name_last) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label">Phone</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $billingProfile?->meta['phone'] ?? '') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label">Company Name</label>
                                <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $billingProfile?->company_name) }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label">Tax ID</label>
                                <input type="text" name="tax_id" class="form-control" value="{{ old('tax_id', $billingProfile?->tax_id) }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label">Billing Email</label>
                                <input type="email" name="billing_email" class="form-control" value="{{ old('billing_email', $billingProfile?->billing_email ?? $user->email) }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label">Country</label>
                                <select name="country" id="billing-country" class="form-control">
                                    @php
                                        $countryValue = strtoupper(old('country', $billingProfile?->country ?? 'US'));
                                        $countryOptions = ['US','CA','GB','DE','FR','ES','IT','NL','BE','AT','CH','SE','NO','DK','FI','PL','CZ','SK','HU','RO','BG','HR','SI','IE','PT','AU','NZ','JP','KR','SG','IN','AE','BR','MX','ZA'];
                                    @endphp
                                    @foreach($countryOptions as $countryCode)
                                        <option value="{{ $countryCode }}" @if($countryValue === $countryCode) selected @endif>{{ $countryCode }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="control-label">Street Search (auto-fill)</label>
                                <input type="text" id="billing-street-search" class="form-control" placeholder="Start typing: house number + street + city">
                                <p class="text-muted small">Type at least 5 characters, then pick a suggestion.</p>
                            </div>
                        </div>
                    </div>
                    <div class="row" id="billing-suggestions-row" style="display:none;">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="control-label">Suggestions</label>
                                <select id="billing-suggestions" class="form-control">
                                    <option value="">Select an address suggestion</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label">Address Line 1</label>
                                <input type="text" name="address_line1" id="billing-address-line1" class="form-control" value="{{ old('address_line1', $billingProfile?->address_line1) }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="control-label">Address Line 2</label>
                                <input type="text" name="address_line2" class="form-control" value="{{ old('address_line2', $billingProfile?->address_line2) }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label">City</label>
                                <input type="text" name="city" id="billing-city" class="form-control" value="{{ old('city', $billingProfile?->city) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label">State / Region</label>
                                <input type="text" name="state" id="billing-state" class="form-control" value="{{ old('state', $billingProfile?->state) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label">Postcode</label>
                                <input type="text" name="postcode" id="billing-postcode" class="form-control" value="{{ old('postcode', $billingProfile?->postcode) }}">
                            </div>
                        </div>
                    </div>
                    <div class="callout callout-info" style="margin-bottom: 0;">
                        <p class="no-margin">
                            <strong>Wallet:</strong>
                            @if($billingWallet)
                                {{ $billingWallet->balance }} {{ $billingWallet->currency }} (locked: {{ $billingWallet->locked_balance }})
                            @else
                                no wallet created
                            @endif
                        </p>
                    </div>
                </div>
                <div class="box-footer">
                    {!! csrf_field() !!}
                    {!! method_field('PATCH') !!}
                    <input type="submit" value="Save Billing Profile" class="btn btn-info btn-sm">
                </div>
            </form>
            @if($billingProfile)
                <div class="box-footer">
                    <form action="{{ route('admin.users.billing-profile.delete', $user->id) }}" method="POST" onsubmit="return confirm('Delete this billing profile?');">
                        {!! csrf_field() !!}
                        {!! method_field('DELETE') !!}
                        <input type="submit" value="Delete Billing Profile" class="btn btn-danger btn-sm">
                    </form>
                </div>
            @endif
        </div>
    </div>
    <div class="col-xs-12">
        <div class="box box-danger">
            <div class="box-header with-border">
                <h3 class="box-title">Delete User</h3>
            </div>
            <div class="box-body">
                <p class="no-margin">There must be no servers associated with this account in order for it to be deleted.</p>
            </div>
            <div class="box-footer">
                <form action="{{ route('admin.users.view', $user->id) }}" method="POST">
                    {!! csrf_field() !!}
                    {!! method_field('DELETE') !!}
                    <input id="delete" type="submit" class="btn btn-sm btn-danger pull-right" {{ $user->servers->count() < 1 ?: 'disabled' }} value="Delete User" />
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        (function () {
            const searchInput = document.getElementById('billing-street-search');
            const suggestionsRow = document.getElementById('billing-suggestions-row');
            const suggestionsSelect = document.getElementById('billing-suggestions');
            const addressLine1 = document.getElementById('billing-address-line1');
            const city = document.getElementById('billing-city');
            const state = document.getElementById('billing-state');
            const postcode = document.getElementById('billing-postcode');
            const country = document.getElementById('billing-country');

            if (!searchInput || !suggestionsRow || !suggestionsSelect) {
                return;
            }

            let timer = null;
            let lastResults = [];

            const resetSuggestions = function () {
                suggestionsSelect.innerHTML = '<option value="">Select an address suggestion</option>';
                suggestionsRow.style.display = 'none';
                lastResults = [];
            };

            searchInput.addEventListener('input', function () {
                const value = (searchInput.value || '').trim();
                if (timer) clearTimeout(timer);

                if (value.length < 5) {
                    resetSuggestions();
                    return;
                }

                timer = setTimeout(function () {
                    fetch('{{ route('admin.users.billing-profile.address-suggestions', $user->id) }}?query=' + encodeURIComponent(value), {
                        method: 'GET',
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    })
                        .then(function (response) { return response.json(); })
                        .then(function (payload) {
                            const items = Array.isArray(payload.data) ? payload.data : [];
                            lastResults = items;
                            if (items.length < 1) {
                                resetSuggestions();
                                return;
                            }

                            suggestionsSelect.innerHTML = '<option value="">Select an address suggestion</option>';
                            items.forEach(function (item, idx) {
                                const option = document.createElement('option');
                                option.value = String(idx);
                                option.textContent = item.label || ('Address #' + (idx + 1));
                                suggestionsSelect.appendChild(option);
                            });
                            suggestionsRow.style.display = '';
                        })
                        .catch(function () {
                            resetSuggestions();
                        });
                }, 350);
            });

            suggestionsSelect.addEventListener('change', function () {
                const idx = Number(suggestionsSelect.value);
                if (Number.isNaN(idx) || !lastResults[idx]) {
                    return;
                }

                const item = lastResults[idx];
                if (item.line1 && addressLine1) addressLine1.value = item.line1;
                if (item.city && city) city.value = item.city;
                if (item.state && state) state.value = item.state;
                if (item.postcode && postcode) postcode.value = item.postcode;
                if (item.country && country) country.value = item.country;
            });
        })();
    </script>
@endsection
