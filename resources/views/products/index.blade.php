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
                            <input type="text" class="form-control" id="product_name" name="product_name" placeholder="Enter product name" required>
                            <div class="invalid-feedback" id="error-product_name"></div>
                        </div>
                        <div class="col-md-3">
                            <label for="quantity_in_stock" class="form-label">Quantity in stock</label>
                            <input type="text" class="form-control" id="quantity_in_stock" name="quantity_in_stock" inputmode="numeric" placeholder="e.g. 10" required>
                            <div class="invalid-feedback" id="error-quantity_in_stock"></div>
                        </div>
                        <div class="col-md-4">
                            <label for="price_per_item" class="form-label">Price per item</label>
                            <input type="text" class="form-control" id="price_per_item" name="price_per_item" inputmode="decimal" placeholder="e.g. 25.00" required>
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

    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="edit-form" novalidate>
                    <div class="modal-header">
                        <h3 class="modal-title h5" id="editModalLabel">Edit Product</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_product_name" class="form-label">Product name</label>
                            <input type="text" class="form-control" id="edit_product_name" placeholder="Enter product name" required>
                            <div class="invalid-feedback" id="error-edit-product_name"></div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_quantity_in_stock" class="form-label">Quantity in stock</label>
                            <input type="text" class="form-control" id="edit_quantity_in_stock" inputmode="numeric" placeholder="e.g. 10" required>
                            <div class="invalid-feedback" id="error-edit-quantity_in_stock"></div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_price_per_item" class="form-label">Price per item</label>
                            <input type="text" class="form-control" id="edit_price_per_item" inputmode="decimal" placeholder="e.g. 25.00" required>
                            <div class="invalid-feedback" id="error-edit-price_per_item"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="edit-submit-btn">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const storeUrl = @json(route('products.store'));
            const updateBaseUrl = @json(url('/products'));

            const form = document.getElementById('product-form');
            const submitBtn = document.getElementById('submit-btn');
            const editForm = document.getElementById('edit-form');
            const editSubmitBtn = document.getElementById('edit-submit-btn');
            const editModal = new bootstrap.Modal(document.getElementById('editModal'));
            const tbody = document.getElementById('products-tbody');
            const grandTotalEl = document.getElementById('grand-total');
            const alertBox = document.getElementById('alert-box');

            const intFmt = new Intl.NumberFormat('en-US');
            const moneyFmt = new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

            function esc(str) {
                const el = document.createElement('div');
                el.textContent = str;
                return el.innerHTML;
            }

            function showAlert(message, type = 'success') {
                alertBox.innerHTML = `
                    <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                        ${esc(message)}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `;
            }

            function clearErrors(prefix = '') {
                ['product_name', 'quantity_in_stock', 'price_per_item'].forEach((field) => {
                    const input = document.getElementById(prefix + field);
                    const err = document.getElementById('error-' + (prefix ? 'edit-' : '') + field);
                    if (input) input.classList.remove('is-invalid');
                    if (err) err.textContent = '';
                });
            }

            function showErrors(errors, prefix = '') {
                Object.entries(errors).forEach(([field, msgs]) => {
                    const input = document.getElementById(prefix + field);
                    const err = document.getElementById('error-' + (prefix ? 'edit-' : '') + field);
                    if (input) input.classList.add('is-invalid');
                    if (err && msgs.length) err.textContent = msgs[0];
                });
            }

            function renderRows(products, grandTotal) {
                grandTotalEl.textContent = '$' + moneyFmt.format(grandTotal);

                if (!products.length) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No products submitted yet.</td></tr>';
                    return;
                }

                tbody.innerHTML = products.map((p) => `
                    <tr>
                        <td>${esc(p.product_name)}</td>
                        <td class="text-end">${intFmt.format(p.quantity_in_stock)}</td>
                        <td class="text-end">$${moneyFmt.format(p.price_per_item)}</td>
                        <td>${esc(p.submitted_at_formatted)}</td>
                        <td class="text-end">$${moneyFmt.format(p.total_value)}</td>
                        <td class="text-center">
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-secondary edit-btn"
                                data-id="${esc(p.id)}"
                                data-name="${esc(p.product_name)}"
                                data-quantity="${esc(String(p.quantity_in_stock))}"
                                data-price="${esc(String(p.price_per_item))}"
                            >Edit</button>
                        </td>
                    </tr>
                `).join('');
            }

            async function sendRequest(url, method, payload) {
                const res = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                return { ok: res.ok, status: res.status, data };
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearErrors();
                submitBtn.disabled = true;

                try {
                    const result = await sendRequest(storeUrl, 'POST', {
                        product_name: document.getElementById('product_name').value,
                        quantity_in_stock: document.getElementById('quantity_in_stock').value,
                        price_per_item: document.getElementById('price_per_item').value
                    });

                    if (!result.ok) {
                        if (result.status === 422 && result.data.errors) {
                            showErrors(result.data.errors);
                        } else {
                            showAlert(result.data.message || 'Failed to save product.', 'danger');
                        }
                        return;
                    }

                    renderRows(result.data.products, result.data.grand_total);
                    form.reset();
                    showAlert(result.data.message || 'Product added.');
                } catch {
                    showAlert('Network error. Please try again.', 'danger');
                } finally {
                    submitBtn.disabled = false;
                }
            });

            tbody.addEventListener('click', (e) => {
                const btn = e.target.closest('.edit-btn');
                if (!btn) return;

                clearErrors('edit_');
                document.getElementById('edit_id').value = btn.dataset.id;
                document.getElementById('edit_product_name').value = btn.dataset.name;
                document.getElementById('edit_quantity_in_stock').value = btn.dataset.quantity;
                document.getElementById('edit_price_per_item').value = btn.dataset.price;
                editModal.show();
            });

            editForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearErrors('edit_');
                editSubmitBtn.disabled = true;

                const id = document.getElementById('edit_id').value;

                try {
                    const result = await sendRequest(`${updateBaseUrl}/${encodeURIComponent(id)}`, 'PUT', {
                        product_name: document.getElementById('edit_product_name').value,
                        quantity_in_stock: document.getElementById('edit_quantity_in_stock').value,
                        price_per_item: document.getElementById('edit_price_per_item').value
                    });

                    if (!result.ok) {
                        if (result.status === 422 && result.data.errors) {
                            showErrors(result.data.errors, 'edit_');
                        } else {
                            showAlert(result.data.message || 'Failed to update product.', 'danger');
                            editModal.hide();
                        }
                        return;
                    }

                    renderRows(result.data.products, result.data.grand_total);
                    editModal.hide();
                    showAlert(result.data.message || 'Product updated.');
                } catch {
                    showAlert('Network error. Please try again.', 'danger');
                } finally {
                    editSubmitBtn.disabled = false;
                }
            });
        })();
    </script>
</body>
</html>
