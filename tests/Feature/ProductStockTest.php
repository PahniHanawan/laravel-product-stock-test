<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProductStockTest extends TestCase
{
    private string $storagePath;

    private ?string $originalContent = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storagePath = storage_path('app/products.json');

        if (File::exists($this->storagePath)) {
            $this->originalContent = File::get($this->storagePath);
        }

        File::delete($this->storagePath);
    }

    protected function tearDown(): void
    {
        if ($this->originalContent !== null) {
            File::put($this->storagePath, $this->originalContent);
        } else {
            File::delete($this->storagePath);
        }

        parent::tearDown();
    }

    public function test_home_page_displays_product_form_and_table(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Product name');
        $response->assertSee('Quantity in stock');
        $response->assertSee('Price per item');
        $response->assertSee('Datetime submitted');
        $response->assertSee('Total value number');
    }

    public function test_storing_product_creates_valid_json_and_calculates_totals(): void
    {
        $response = $this->postJson('/products', [
            'product_name' => 'Mechanical Keyboard',
            'quantity_in_stock' => 10,
            'price_per_item' => 75.50,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('products.0.product_name', 'Mechanical Keyboard')
            ->assertJsonPath('products.0.quantity_in_stock', 10)
            ->assertJsonPath('products.0.price_per_item', 75.5)
            ->assertJsonPath('products.0.total_value', 755)
            ->assertJsonPath('grand_total', 755);

        $this->assertFileExists($this->storagePath);

        $saved = json_decode(File::get($this->storagePath), true);
        $this->assertIsArray($saved);
        $this->assertCount(1, $saved);
        $this->assertSame('Mechanical Keyboard', $saved[0]['product_name']);
    }

    public function test_multiple_products_are_ordered_by_submitted_datetime_and_summed(): void
    {
        $this->travel(-10)->minutes();
        $this->postJson('/products', [
            'product_name' => 'Mouse',
            'quantity_in_stock' => 5,
            'price_per_item' => 20,
        ])->assertStatus(201);

        $this->travelBack();
        $this->postJson('/products', [
            'product_name' => 'Monitor',
            'quantity_in_stock' => 2,
            'price_per_item' => 300,
        ])->assertStatus(201);

        $response = $this->getJson('/products');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'products')
            ->assertJsonPath('products.0.product_name', 'Monitor')
            ->assertJsonPath('products.1.product_name', 'Mouse')
            ->assertJsonPath('grand_total', 700);
    }

    public function test_product_line_can_be_updated_and_totals_recalculated(): void
    {
        $createResponse = $this->postJson('/products', [
            'product_name' => 'USB Hub',
            'quantity_in_stock' => 4,
            'price_per_item' => 15,
        ]);

        $id = $createResponse->json('products.0.id');

        $updateResponse = $this->putJson("/products/{$id}", [
            'product_name' => 'USB-C Hub',
            'quantity_in_stock' => 6,
            'price_per_item' => 20,
        ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('products.0.product_name', 'USB-C Hub')
            ->assertJsonPath('products.0.quantity_in_stock', 6)
            ->assertJsonPath('products.0.price_per_item', 20)
            ->assertJsonPath('products.0.total_value', 120)
            ->assertJsonPath('grand_total', 120);
    }

    public function test_store_validates_required_and_numeric_fields(): void
    {
        $response = $this->postJson('/products', [
            'product_name' => '',
            'quantity_in_stock' => -1,
            'price_per_item' => 'invalid',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_name', 'quantity_in_stock', 'price_per_item']);
    }
}
