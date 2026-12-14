<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Sparepart;
use App\Models\Store;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Store $supplier;

    private Store $store;

    private Sparepart $sparepart;

    private User $customer;

    private User $supplierUser;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Z1', 'Z2', 'Z3', 'Z4', 'Z5', 'Z6'] as $code) {
            Zone::create(['code' => $code, 'name' => 'Zona '.$code]);
        }

        $this->supplier = Store::create([
            'store_code' => 'SUP-TEST',
            'store_name' => 'PT Jateng Top',
            'type' => 'supplier',
            'latitude' => -7.008493,
            'longitude' => 110.468946,
        ]);

        $this->store = Store::create([
            'store_code' => 'TOKO-TEST',
            'store_name' => 'Toko Uji',
            'type' => 'customer',
            'city' => 'Semarang',
            'latitude' => -7.008493,
            'longitude' => 110.513946,
        ]);

        $this->sparepart = Sparepart::create([
            'name' => 'Ban Uji',
            'brand' => 'IRC',
            'size' => '80/90-14',
            'type' => 'tubeless',
            'weight' => 3.2,
            'stock' => 20,
            'price' => 100000,
        ]);

        $this->customer = User::create([
            'name' => 'Admin Toko Uji',
            'email' => 'admin.toko.uji@example.com',
            'password' => Hash::make('password'),
            'store_id' => $this->store->id,
            'role' => 'customer_admin',
        ]);

        $this->supplierUser = User::create([
            'name' => 'Supplier Admin',
            'email' => 'supplier.test@example.com',
            'password' => Hash::make('password'),
            'store_id' => $this->supplier->id,
            'role' => 'supplier_admin',
        ]);
    }

    private function draftOrder(): Order
    {
        $this->actingAs($this->customer)->post('/orders')->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    private function addItem(Order $order, int $quantity = 2): void
    {
        $this->actingAs($this->customer)
            ->post("/orders/{$order->id}/items", [
                'sparepart_id' => $this->sparepart->id,
                'quantity' => $quantity,
            ])
            ->assertSessionHas('success');
    }

    public function test_registration_logs_in_and_asks_for_store_location(): void
    {
        $response = $this->post('/register', [
            'store_name' => 'Toko Baru Registrasi',
            'city' => 'Semarang',
            'name' => 'Pemilik Baru',
            'email' => 'admin.toko101@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('store.profile.edit'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('stores', ['store_name' => 'Toko Baru Registrasi', 'type' => 'customer']);
        $this->assertDatabaseHas('users', ['email' => 'admin.toko101@example.com', 'role' => 'customer_admin']);
    }

    public function test_customer_can_create_a_draft_order(): void
    {
        $order = $this->draftOrder();

        $this->assertSame('draft', $order->status);
        $this->assertSame($this->store->id, $order->store_id);
    }

    public function test_adding_item_recalculates_weight_volume_and_load(): void
    {
        $order = $this->draftOrder();
        $this->addItem($order, 2);

        $order->refresh();

        $this->assertEqualsWithDelta(6.4, $order->total_weight, 0.01);
        $this->assertGreaterThan(0, $order->total_volume);
        $this->assertGreaterThan(0, $order->total_load);
        $this->assertEqualsWithDelta(
            max($order->total_weight, $order->total_volume * 250),
            $order->total_load,
            0.01
        );
    }

    public function test_removing_item_recalculates_weight(): void
    {
        $order = $this->draftOrder();
        $this->addItem($order, 3);

        $item = $order->items()->firstOrFail();

        $this->actingAs($this->customer)
            ->delete("/orders/items/{$item->id}")
            ->assertSessionHas('success');

        $this->assertEqualsWithDelta(0.0, $order->fresh()->total_weight, 0.01);
    }

    public function test_preview_checkout_stores_distance_and_shipping_cost(): void
    {
        $order = $this->draftOrder();
        $this->addItem($order);

        $this->actingAs($this->customer)
            ->post("/orders/{$order->id}/preview")
            ->assertSessionHas('success');

        $shipment = $order->fresh()->shipment;

        $this->assertNotNull($shipment);
        $this->assertGreaterThan(4, $shipment->distance_km);
        $this->assertLessThan(6, $shipment->distance_km);

        $expected = (int) (ceil($shipment->distance_km * config('shipping.rate_per_km') / config('shipping.round_to')) * config('shipping.round_to'));

        $this->assertSame($expected, (int) $shipment->shipping_cost);
    }

    public function test_order_beyond_service_limit_is_rejected(): void
    {
        $farStore = Store::create([
            'store_code' => 'TOKO-FAR',
            'store_name' => 'Toko Jauh',
            'type' => 'customer',
            'latitude' => -6.2,
            'longitude' => 106.816666,
        ]);

        $farUser = User::create([
            'name' => 'Admin Jauh',
            'email' => 'admin.jauh@example.com',
            'password' => Hash::make('password'),
            'store_id' => $farStore->id,
            'role' => 'customer_admin',
        ]);

        $this->actingAs($farUser)->post('/orders');
        $order = Order::where('store_id', $farStore->id)->firstOrFail();

        $this->actingAs($farUser)
            ->post("/orders/{$order->id}/items", [
                'sparepart_id' => $this->sparepart->id,
                'quantity' => 1,
            ]);

        $this->actingAs($farUser)
            ->post("/orders/{$order->id}/preview")
            ->assertSessionHas('error');

        $this->assertNull($order->fresh()->shipment);
    }

    public function test_final_checkout_submits_order_and_decrements_stock(): void
    {
        $order = $this->draftOrder();
        $this->addItem($order, 2);

        $this->actingAs($this->customer)->post("/orders/{$order->id}/preview");
        $this->actingAs($this->customer)
            ->post("/orders/{$order->id}/final-checkout")
            ->assertRedirect(route('orders.index'));

        $order->refresh();

        $this->assertSame('submitted', $order->status);
        $this->assertNotNull($order->submitted_at);
        $this->assertSame(18, $this->sparepart->fresh()->stock);
    }

    public function test_double_checkout_is_rejected_and_stock_is_decremented_once(): void
    {
        $order = $this->draftOrder();
        $this->addItem($order, 2);

        $this->actingAs($this->customer)->post("/orders/{$order->id}/preview");
        $this->actingAs($this->customer)->post("/orders/{$order->id}/final-checkout");

        $this->actingAs($this->customer)
            ->post("/orders/{$order->id}/final-checkout")
            ->assertSessionHas('error');

        $this->assertSame(18, $this->sparepart->fresh()->stock);
        $this->assertSame('submitted', $order->fresh()->status);
    }

    public function test_empty_order_cannot_be_checked_out(): void
    {
        $order = $this->draftOrder();

        $this->actingAs($this->customer)->post("/orders/{$order->id}/preview");

        $this->actingAs($this->customer)
            ->post("/orders/{$order->id}/final-checkout")
            ->assertSessionHas('error');

        $this->assertSame('draft', $order->fresh()->status);
    }

    public function test_customer_cannot_change_another_stores_order(): void
    {
        $order = $this->draftOrder();
        $this->addItem($order, 1);

        $otherStore = Store::create([
            'store_code' => 'TOKO-LAIN',
            'store_name' => 'Toko Lain',
            'type' => 'customer',
            'latitude' => -7.01,
            'longitude' => 110.47,
        ]);

        $otherUser = User::create([
            'name' => 'Admin Lain',
            'email' => 'admin.lain@example.com',
            'password' => Hash::make('password'),
            'store_id' => $otherStore->id,
            'role' => 'customer_admin',
        ]);

        $this->actingAs($otherUser)
            ->post("/orders/{$order->id}/items", [
                'sparepart_id' => $this->sparepart->id,
                'quantity' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->post("/orders/{$order->id}/preview")
            ->assertForbidden();
    }

    public function test_only_supplier_can_ship_an_order(): void
    {
        $order = $this->draftOrder();
        $this->addItem($order, 1);
        $this->actingAs($this->customer)->post("/orders/{$order->id}/preview");
        $this->actingAs($this->customer)->post("/orders/{$order->id}/final-checkout");

        $this->actingAs($this->customer)
            ->post("/supplier/orders/{$order->id}/ship")
            ->assertForbidden();
    }

    public function test_supplier_priority_and_shipping_flow(): void
    {
        $order = $this->draftOrder();
        $this->addItem($order, 2);
        $this->actingAs($this->customer)->post("/orders/{$order->id}/preview");
        $this->actingAs($this->customer)->post("/orders/{$order->id}/final-checkout");

        $this->actingAs($this->supplierUser)
            ->post("/supplier/orders/{$order->id}/process")
            ->assertRedirect(route('supplier.orders.show', $order->id));

        $order->refresh();
        $this->assertSame('processed', $order->status);
        $this->assertNotNull($order->shipment->calculated_at);
        $this->assertNotNull($order->shipment->priority_label);
        $this->assertNotNull($order->shipment->fuzzy_detail);

        $this->actingAs($this->supplierUser)
            ->post("/supplier/orders/{$order->id}/ship")
            ->assertRedirect(route('supplier.orders.show', $order->id));

        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->shipment->shipped_at);

        $this->actingAs($this->supplierUser)->post("/supplier/orders/{$order->id}/deliver");

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->shipment->delivered_at);
    }

    public function test_supplier_cannot_process_a_draft_order(): void
    {
        $order = $this->draftOrder();
        $this->addItem($order, 1);

        $this->actingAs($this->supplierUser)
            ->post("/supplier/orders/{$order->id}/process")
            ->assertSessionHas('error');

        $this->assertSame('draft', $order->fresh()->status);
    }
}
