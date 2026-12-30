<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Product Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5" style="max-width: 960px;">
        <h1 class="h3 mb-4">Product Stock</h1>

        <div id="alert-box"></div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h2 class="h5 mb-0">Add Product</h2>
            </div>
            <div class="card-body">
                <form id="product-form" novalidate>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="product_name" class="form-label">Product name</label>
                            <input type="text" class="form-control" id="product_name" name="product_name" required>
                            <div class="invalid-feedback" id="error-product_name"></div>
                        </div>
                        <div class="col-md-3">
                            <label for="quantity_in_stock" class="form-label">Quantity in stock</label>
                            <input type="text" class="form-control" id="quantity_in_stock" name="quantity_in_stock" inputmode="numeric" required>
                            <div class="invalid-feedback" id="error-quantity_in_stock"></div>
                        </div>
                        <div class="col-md-4">
                            <label for="price_per_item" class="form-label">Price per item</label>
                            <input type="text" class="form-control" id="price_per_item" name="price_per_item" inputmode="decimal" required>
                            <div class="invalid-feedback" id="error-price_per_item"></div>
                        </div>
                    </div>
                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-primary" id="submit-btn">Submit</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h2 class="h5 mb-0">Submitted Products</h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product name</th>
                                <th class="text-end">Quantity in stock</th>
                                <th class="text-end">Price per item</th>
                                <th>Datetime submitted</th>
                                <th class="text-end">Total value number</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="products-tbody">
                            @forelse ($products as $product)
                                <tr>
                                    <td>{{ $product['product_name'] }}</td>
                                    <td class="text-end">{{ number_format($product['quantity_in_stock']) }}</td>
                                    <td class="text-end">${{ number_format($product['price_per_item'], 2) }}</td>
                                    <td>{{ $product['submitted_at_formatted'] }}</td>
                                    <td class="text-end">${{ number_format($product['total_value'], 2) }}</td>
                                    <td class="text-center">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary edit-btn"
                                            data-id="{{ $product['id'] }}"
                                            data-name="{{ $product['product_name'] }}"
                                            data-quantity="{{ $product['quantity_in_stock'] }}"
                                            data-price="{{ $product['price_per_item'] }}"
                                        >
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No products submitted yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="4" class="text-end">Total</td>
                                <td class="text-end" id="grand-total">${{ number_format($grandTotal, 2) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
