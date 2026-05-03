@extends('layouts.admin')

@section('title')
    Billing Products
@endsection

@section('content-header')
    <h1>Billing<small>Products</small></h1>
@endsection

@section('content')
<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">Manage Products</h3>
        <div class="box-tools">
            <button class="btn btn-sm btn-primary" id="create-product-btn">Create Product</button>
        </div>
    </div>
    <div class="box-body" id="create-product-panel" style="display:none;border-bottom:1px solid #f4f4f4;">
        <div class="row">
            <div class="col-md-2">
                <div class="form-group">
                    <label>Type</label>
                    <select class="form-control" id="create-type">
                        <option value="server">server</option>
                        <option value="addon">addon</option>
                        <option value="credit">credit</option>
                        <option value="service">service</option>
                        <option value="custom">custom</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" id="create-name" class="form-control" placeholder="Product name">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label>Slug</label>
                    <input type="text" id="create-slug" class="form-control" placeholder="product-slug">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" id="create-description" class="form-control" placeholder="Optional description">
                </div>
            </div>
        </div>
        <hr style="margin:10px 0 14px;">
        <div class="row">
            <div class="col-md-2">
                <div class="form-group">
                    <label>Price (minor units)</label>
                    <input type="number" min="0" id="create-price-amount" class="form-control" placeholder="1000">
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-group">
                    <label>Setup fee</label>
                    <input type="number" min="0" id="create-price-setup-fee" class="form-control" placeholder="0" value="0">
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-group">
                    <label>Interval unit</label>
                    <select class="form-control" id="create-price-interval-unit">
                        <option value="month">month</option>
                        <option value="day">day</option>
                        <option value="week">week</option>
                        <option value="year">year</option>
                    </select>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-group">
                    <label>Interval count</label>
                    <input type="number" min="1" id="create-price-interval-count" class="form-control" value="1">
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-group">
                    <label>Trial days</label>
                    <input type="number" min="0" id="create-price-trial-days" class="form-control" value="0">
                </div>
            </div>
            <div class="col-md-2">
                <label><input type="checkbox" id="create-with-price" checked> Create default price</label>
            </div>
        </div>
        <div id="server-package-fields" style="display:none;">
            <hr style="margin:10px 0 14px;">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Server Name Template</label>
                        <input type="text" id="tmpl-name" class="form-control" placeholder="Starter Server">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Allocation ID</label>
                        <input type="number" min="1" id="tmpl-allocation-id" class="form-control" placeholder="1">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Egg ID</label>
                        <input type="number" min="1" id="tmpl-egg-id" class="form-control" placeholder="1">
                    </div>
                </div>
                <div class="col-md-1">
                    <div class="form-group">
                        <label>RAM</label>
                        <input type="number" min="1" id="tmpl-memory" class="form-control" placeholder="2048">
                    </div>
                </div>
                <div class="col-md-1">
                    <div class="form-group">
                        <label>Disk</label>
                        <input type="number" min="1" id="tmpl-disk" class="form-control" placeholder="10240">
                    </div>
                </div>
                <div class="col-md-1">
                    <div class="form-group">
                        <label>CPU</label>
                        <input type="number" min="1" id="tmpl-cpu" class="form-control" placeholder="100">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Docker Image</label>
                        <input type="text" id="tmpl-image" class="form-control" placeholder="ghcr.io/...">
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-3">
                <label><input type="checkbox" id="create-public" checked> Public</label>
            </div>
            <div class="col-md-3">
                <label><input type="checkbox" id="create-active" checked> Active</label>
            </div>
            <div class="col-md-6 text-right">
                <button class="btn btn-default" id="cancel-create-product-btn">Cancel</button>
                <button class="btn btn-success" id="save-create-product-btn">Create</button>
            </div>
        </div>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Name</th><th>Slug</th><th>Type</th><th>Status</th><th>Default Price</th><th>Actions</th></tr></thead>
            <tbody>
            @foreach($products as $product)
                <tr>
                    <td>{{ $product->id }}</td>
                    <td>{{ $product->name }}</td>
                    <td>{{ $product->slug }}</td>
                    <td>{{ $product->type }}</td>
                    <td>{{ $product->is_active ? 'active' : 'inactive' }}</td>
                    <td>{{ optional($product->prices->firstWhere('is_default', true))->amount ?? '-' }}</td>
                    <td>
                        <button
                            class="btn btn-xs btn-primary"
                            data-action="edit-product"
                            data-id="{{ $product->id }}"
                            data-name="{{ $product->name }}"
                            data-slug="{{ $product->slug }}"
                            data-type="{{ $product->type }}"
                            data-description="{{ $product->description }}"
                            data-public="{{ $product->is_public ? 1 : 0 }}"
                            data-active="{{ $product->is_active ? 1 : 0 }}"
                        >Edit</button>
                        <button class="btn btn-xs btn-danger" data-action="delete-product" data-id="{{ $product->id }}">Archive/Delete</button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="box-footer">{{ $products->links() }}</div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        const PRODUCTS_ENDPOINT = '/api/application/billing/products';

        function slugify(value) {
            return String(value || '')
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '')
                .slice(0, 191);
        }

        $('#create-product-btn').on('click', function () {
            $('#create-product-panel').slideDown(120);
        });

        $('#cancel-create-product-btn').on('click', function () {
            $('#create-product-panel').slideUp(120);
        });

        $('#create-name').on('input', function () {
            const slug = $('#create-slug').val();
            if (!slug) {
                $('#create-slug').val(slugify($(this).val()));
            }
        });

        $('#create-type').on('change', function () {
            const isServer = String($(this).val()) === 'server';
            $('#server-package-fields').toggle(isServer);
        }).trigger('change');

        $('#save-create-product-btn').on('click', function () {
            const payload = {
                type: $('#create-type').val(),
                name: $('#create-name').val(),
                slug: $('#create-slug').val() || slugify($('#create-name').val()),
                description: $('#create-description').val() || null,
                is_public: $('#create-public').is(':checked'),
                is_active: $('#create-active').is(':checked'),
            };

            if (!payload.name || !payload.slug) {
                alert('Name and slug are required.');
                return;
            }

            const withPrice = $('#create-with-price').is(':checked');

            $.ajax({
                method: 'POST',
                url: PRODUCTS_ENDPOINT,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify(payload),
            }).done((res) => {
                const product = res?.data;
                if (!product || !product.id) {
                    window.location.reload();
                    return;
                }

                const afterTemplate = function () {
                    window.location.reload();
                };

                const createTemplateIfNeeded = function () {
                    if (String(payload.type) !== 'server') {
                        afterTemplate();
                        return;
                    }

                    const templatePayload = {
                        template: {
                            name: $('#tmpl-name').val() || payload.name,
                            allocation_id: Number($('#tmpl-allocation-id').val() || 0),
                            egg_id: Number($('#tmpl-egg-id').val() || 0),
                            memory: Number($('#tmpl-memory').val() || 0),
                            disk: Number($('#tmpl-disk').val() || 0),
                            cpu: Number($('#tmpl-cpu').val() || 0),
                            image: $('#tmpl-image').val() || '',
                        },
                    };

                    if (!templatePayload.template.allocation_id || !templatePayload.template.egg_id || !templatePayload.template.memory || !templatePayload.template.disk || !templatePayload.template.cpu) {
                        alert('Server product created, but template is incomplete. Fill template values and save package later.');
                        afterTemplate();
                        return;
                    }

                    $.ajax({
                        method: 'POST',
                        url: PRODUCTS_ENDPOINT + '/' + product.id + '/server-template',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        contentType: 'application/json',
                        data: JSON.stringify(templatePayload),
                    }).done(afterTemplate)
                      .fail((xhr) => alert(xhr?.responseJSON?.error || xhr?.responseJSON?.message || 'Server template save failed.'));
                };

                if (!withPrice) {
                    createTemplateIfNeeded();
                    return;
                }

                const pricePayload = {
                    product_id: Number(product.id),
                    amount: Number($('#create-price-amount').val() || 0),
                    setup_fee: Number($('#create-price-setup-fee').val() || 0),
                    interval_unit: $('#create-price-interval-unit').val(),
                    interval_count: Number($('#create-price-interval-count').val() || 1),
                    trial_days: Number($('#create-price-trial-days').val() || 0),
                    is_default: true,
                    is_active: true,
                };
                if (pricePayload.amount <= 0) {
                    alert('Product created, but price amount must be > 0. Add a price before checkout.');
                    createTemplateIfNeeded();
                    return;
                }

                $.ajax({
                    method: 'POST',
                    url: '/api/application/billing/prices',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    contentType: 'application/json',
                    data: JSON.stringify(pricePayload),
                }).done(createTemplateIfNeeded)
                  .fail((xhr) => alert(xhr?.responseJSON?.error || xhr?.responseJSON?.message || 'Price creation failed.'));
            })
              .fail((xhr) => alert(xhr?.responseJSON?.error || xhr?.responseJSON?.message || 'Failed to create product.'));
        });

        $(document).on('click', '[data-action="edit-product"]', function () {
            const id = $(this).data('id');
            const currentName = $(this).data('name');
            const currentSlug = $(this).data('slug');
            const currentType = $(this).data('type');
            const currentDescription = $(this).data('description') || '';
            const currentPublic = Number($(this).data('public')) === 1;
            const currentActive = Number($(this).data('active')) === 1;

            const name = prompt('Product name:', currentName);
            if (name === null) return;
            const slug = prompt('Slug:', currentSlug);
            if (slug === null) return;
            const type = prompt('Type (server/addon/credit/service/custom):', currentType);
            if (type === null) return;
            const description = prompt('Description (optional):', currentDescription);
            if (description === null) return;
            const isPublic = confirm('Should this product be public? OK = public, Cancel = private.');
            const isActive = confirm('Should this product be active? OK = active, Cancel = inactive.');

            $.ajax({
                method: 'PATCH',
                url: PRODUCTS_ENDPOINT + '/' + id,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                contentType: 'application/json',
                data: JSON.stringify({
                    name: name.trim(),
                    slug: slugify(slug),
                    type: String(type).trim(),
                    description: String(description).trim() || null,
                    is_public: isPublic,
                    is_active: isActive,
                }),
            }).done(() => window.location.reload())
              .fail((xhr) => alert(xhr?.responseJSON?.error || xhr?.responseJSON?.message || 'Failed to update product.'));
        });

        $(document).on('click', '[data-action="delete-product"]', function () {
            const id = $(this).data('id');
            if (!confirm('Archive/delete this product? If services exist, product will be archived (deactivated).')) return;

            $.ajax({
                method: 'DELETE',
                url: PRODUCTS_ENDPOINT + '/' + id,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            }).done(() => window.location.reload())
              .fail((xhr) => alert(xhr?.responseJSON?.error || xhr?.responseJSON?.message || 'Failed to delete/archive product.'));
        });
    </script>
@endsection
