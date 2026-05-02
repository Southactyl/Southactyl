@extends('layouts.admin')

@section('title')
    Billing Products
@endsection

@section('content-header')
    <h1>Billing<small>Products</small></h1>
@endsection

@section('content')
<div class="box">
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Status</th><th>Default Price</th></tr></thead>
            <tbody>
            @foreach($products as $product)
                <tr>
                    <td>{{ $product->id }}</td>
                    <td>{{ $product->name }}</td>
                    <td>{{ $product->type }}</td>
                    <td>{{ $product->is_active ? 'active' : 'inactive' }}</td>
                    <td>{{ optional($product->prices->firstWhere('is_default', true))->amount ?? '-' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="box-footer">{{ $products->links() }}</div>
</div>
@endsection