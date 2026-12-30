<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    private function storageFile(): string
    {
        return storage_path('app/products.json');
    }

    public function index(): View
    {
        $data = $this->formatProducts($this->readProducts());

        return view('products.index', [
            'products' => $data['products'],
            'grandTotal' => $data['grand_total'],
        ]);
    }

    public function list(): JsonResponse
    {
        return response()->json(
            $this->formatProducts($this->readProducts())
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'quantity_in_stock' => ['required', 'integer', 'min:0'],
            'price_per_item' => ['required', 'numeric', 'min:0'],
        ]);

        $products = $this->readProducts();

        $products[] = [
            'id' => (string) Str::uuid(),
            'product_name' => trim($validated['product_name']),
            'quantity_in_stock' => (int) $validated['quantity_in_stock'],
            'price_per_item' => round((float) $validated['price_per_item'], 2),
            'submitted_at' => now()->toIso8601String(),
        ];

        $this->saveProducts($products);

        return response()->json([
            'message' => 'Product added successfully.',
            ...$this->formatProducts($products),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'quantity_in_stock' => ['required', 'integer', 'min:0'],
            'price_per_item' => ['required', 'numeric', 'min:0'],
        ]);

        $products = $this->readProducts();
        $found = false;

        foreach ($products as &$product) {
            if (($product['id'] ?? null) === $id) {
                $product['product_name'] = trim($validated['product_name']);
                $product['quantity_in_stock'] = (int) $validated['quantity_in_stock'];
                $product['price_per_item'] = round((float) $validated['price_per_item'], 2);
                $found = true;
                break;
            }
        }
        unset($product);

        if (! $found) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $this->saveProducts($products);

        return response()->json([
            'message' => 'Product updated successfully.',
            ...$this->formatProducts($products),
        ]);
    }

    private function readProducts(): array
    {
        $path = $this->storageFile();

        if (! file_exists($path)) {
            return [];
        }

        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            return [];
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function saveProducts(array $products): void
    {
        $path = $this->storageFile();
        $dir = dirname($path);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $json = json_encode(array_values($products), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($path, $json . PHP_EOL, LOCK_EX);
    }

    private function formatProducts(array $products): array
    {
        usort($products, fn (array $a, array $b) => strcmp($b['submitted_at'] ?? '', $a['submitted_at'] ?? ''));

        $grandTotal = 0.0;

        $items = array_map(function (array $item) use (&$grandTotal) {
            $qty = (int) ($item['quantity_in_stock'] ?? 0);
            $price = (float) ($item['price_per_item'] ?? 0);
            $totalValue = round($qty * $price, 2);
            $grandTotal += $totalValue;

            $submittedAt = $item['submitted_at'] ?? '';

            return [
                'id' => (string) ($item['id'] ?? ''),
                'product_name' => (string) ($item['product_name'] ?? ''),
                'quantity_in_stock' => $qty,
                'price_per_item' => $price,
                'submitted_at' => $submittedAt,
                'submitted_at_formatted' => $submittedAt !== '' ? Carbon::parse($submittedAt)->format('Y-m-d H:i:s') : '',
                'total_value' => $totalValue,
            ];
        }, $products);

        return [
            'products' => $items,
            'grand_total' => round($grandTotal, 2),
        ];
    }
}
