<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Category;
use App\Models\RawMaterial;
use App\Models\ShoppingPlan;
use App\Models\StockTransaction;
use App\Models\StorageBatch;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OperationsControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_inventory_page_uses_catalog_design_and_hides_summary_and_recipe_navigation(): void
    {
        Category::create(['name' => 'Bahan pokok']);
        RawMaterial::create([
            'category_id' => 1,
            'name' => 'Beras',
            'code' => 'BB001',
            'stock' => 12,
            'minimum_stock' => 5,
            'unit' => 'kg',
            'price' => 15000,
        ]);

        $this->get(route('dashboard', ['search' => 'Beras']))
            ->assertOk()
            ->assertSeeText('Persediaan bahan baku')
            ->assertSeeText('Beras')
            ->assertSeeText('Catat stok masuk / keluar')
            ->assertDontSeeText('Ringkasan')
            ->assertDontSeeText('Menu & resep');
    }

    public function test_perishable_stock_cannot_exceed_five_kg_through_stock_transactions(): void
    {
        $material = RawMaterial::where('code', 'KTL-001')->firstOrFail();
        $material->update(['stock' => 4]);
        $user = User::create([
            'name' => 'Pengelola',
            'email' => 'batas-stok@example.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->from(route('stock-transactions.create'))
            ->post(route('stock-transactions.store'), [
                'raw_material_id' => $material->id,
                'type' => 'in',
                'quantity' => 2,
                'transaction_date' => today()->toDateString(),
                'storage_location' => 'chiller',
                'stored_at' => now()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('stock-transactions.create'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('raw_materials', ['id' => $material->id, 'stock' => 4]);
        $this->assertDatabaseCount('stock_transactions', 0);

        $this->from(route('stock-transactions.create'))
            ->post(route('stock-transactions.store'), [
                'raw_material_id' => $material->id,
                'type' => 'adjustment',
                'quantity' => 6,
                'transaction_date' => today()->toDateString(),
            ])
            ->assertRedirect(route('stock-transactions.create'))
            ->assertSessionHasErrors('quantity');

        $this->actingAs($user)
            ->post(route('stock-transactions.store'), [
                'raw_material_id' => $material->id,
                'type' => 'out',
                'quantity' => 1,
                'transaction_date' => today()->toDateString(),
            ])
            ->assertRedirect(route('stock-transactions.index'));

        $this->assertDatabaseHas('raw_materials', ['id' => $material->id, 'stock' => 3]);
    }

    public function test_manual_inventory_edit_cannot_raise_limited_stock_above_five_kg(): void
    {
        $material = RawMaterial::where('code', 'KTL-001')->firstOrFail();
        $material->update(['stock' => 4]);

        $this->from(route('raw-materials.edit', $material))
            ->put(route('raw-materials.update', $material), [
                'category_id' => $material->category_id,
                'name' => $material->name,
                'code' => $material->code,
                'stock' => 6,
                'minimum_stock' => $material->minimum_stock,
                'unit' => $material->unit,
                'price' => $material->price,
            ])
            ->assertRedirect(route('raw-materials.edit', $material))
            ->assertSessionHasErrors('stock');

        $this->assertDatabaseHas('raw_materials', ['id' => $material->id, 'stock' => 4]);
    }

    public function test_planned_purchases_reserve_capacity_and_cannot_exceed_five_kg(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();
        $material->update(['stock' => 3]);

        $this->post(route('shopping-list.store'), [
            'raw_material_id' => $material->id,
            'planned_date' => today()->toDateString(),
            'quantity' => 2,
        ])->assertRedirect(route('shopping-list.index'));

        $this->from(route('shopping-list.index'))
            ->post(route('shopping-list.store'), [
                'raw_material_id' => $material->id,
                'planned_date' => today()->toDateString(),
                'quantity' => 1,
            ])
            ->assertRedirect(route('shopping-list.index'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('shopping_plans', 1);
    }

    public function test_beef_bones_are_hidden_without_deleting_the_material_record(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSeeText('Tulang Sapi (Mentah untuk Kaldu)');

        $this->assertDatabaseHas('raw_materials', [
            'code' => 'KTL-004',
            'is_active' => false,
        ]);
    }

    public function test_receiving_a_preexisting_plan_is_rejected_if_it_would_exceed_the_cap(): void
    {
        $material = RawMaterial::where('code', 'KTL-002')->firstOrFail();
        $material->update(['stock' => 4]);
        $plan = ShoppingPlan::create([
            'raw_material_id' => $material->id,
            'planned_date' => today()->toDateString(),
            'quantity' => 2,
            'status' => 'planned',
        ]);

        $this->from(route('shopping-list.index'))
            ->patch(route('shopping-list.receive', $plan), ['storage_location' => 'chiller'])
            ->assertRedirect(route('shopping-list.index'))
            ->assertSessionHasErrors('storage_location');

        $this->assertDatabaseHas('raw_materials', ['id' => $material->id, 'stock' => 4]);
        $this->assertDatabaseHas('shopping_plans', ['id' => $plan->id, 'status' => 'planned']);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_shopping_plan_is_saved_within_three_month_window(): void
    {
        $this->travelTo(Carbon::parse('2026-10-28 09:00:00'));
        Category::create(['name' => 'Bahan pokok']);
        $material = RawMaterial::create([
            'category_id' => 1,
            'name' => 'Beras',
            'code' => 'BB002',
            'stock' => 12,
            'minimum_stock' => 5,
            'unit' => 'kg',
            'price' => 15000,
        ]);

        $this->post(route('shopping-list.store'), [
            'raw_material_id' => $material->id,
            'planned_date' => '2027-01-28',
            'quantity' => 10,
            'notes' => 'Belanja bulanan',
        ])->assertRedirect(route('shopping-list.index'));

        $this->assertDatabaseHas('shopping_plans', [
            'raw_material_id' => $material->id,
            'quantity' => 10,
            'status' => 'planned',
        ]);
        $this->assertSame('2027-01-28', ShoppingPlan::firstOrFail()->planned_date->toDateString());
    }

    public function test_shopping_plan_rejects_dates_beyond_three_months(): void
    {
        $this->travelTo(Carbon::parse('2026-10-28 09:00:00'));
        Category::create(['name' => 'Bahan pokok']);
        $material = RawMaterial::create([
            'category_id' => 1,
            'name' => 'Beras',
            'code' => 'BB003',
            'stock' => 12,
            'minimum_stock' => 5,
            'unit' => 'kg',
            'price' => 15000,
        ]);

        $this->from(route('shopping-list.index'))
            ->post(route('shopping-list.store'), [
                'raw_material_id' => $material->id,
                'planned_date' => '2027-01-29',
                'quantity' => 10,
            ])
            ->assertRedirect(route('shopping-list.index'))
            ->assertSessionHasErrors('planned_date');

        $this->assertDatabaseCount('shopping_plans', 0);
    }

    public function test_receiving_a_shopping_plan_adds_stock_once_and_records_a_transaction(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();
        $material->update(['stock' => 2]);
        $plan = ShoppingPlan::create([
            'raw_material_id' => $material->id,
            'planned_date' => '2026-10-28',
            'quantity' => 3,
            'status' => 'planned',
        ]);
        $user = User::create([
            'name' => 'Pengelola',
            'email' => 'penerimaan@example.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->patch(route('shopping-list.receive', $plan), ['storage_location' => 'chiller'])
            ->assertRedirect(route('shopping-list.index'));

        $this->assertDatabaseHas('raw_materials', [
            'id' => $material->id,
            'stock' => 5,
        ]);
        $this->assertDatabaseHas('shopping_plans', [
            'id' => $plan->id,
            'status' => 'received',
        ]);
        $this->assertDatabaseHas('stock_transactions', [
            'raw_material_id' => $material->id,
            'type' => 'in',
            'quantity' => 3,
            'previous_stock' => 2,
            'current_stock' => 5,
        ]);
        $this->assertDatabaseHas('storage_batches', [
            'raw_material_id' => $material->id,
            'storage_location' => 'chiller',
            'remaining_quantity' => 3,
        ]);

        $this->patch(route('shopping-list.receive', $plan));

        $this->assertDatabaseCount('stock_transactions', 1);
    }

    public function test_shelf_life_page_lists_bakso_and_drink_stock_catalog(): void
    {
        $this->get(route('shelf-life.index'))
            ->assertOk()
            ->assertSeeText('Ketahanan bahan baku')
            ->assertSeeText('Pentol Bakso & Tahu Bakso')
            ->assertSeeText('Sachet Utuh (Kopi, Teh, NutriSari, Pop Ice)')
            ->assertSeeText('Biang Teh / Simple Syrup (Gula Cair)')
            ->assertDontSeeText('Tulang Sapi (Mentah untuk Kaldu)')
            ->assertSeeText('Maks. 2 jam')
            ->assertSeeText('Lewat batas aman');

        $this->assertDatabaseHas('raw_materials', [
            'code' => 'KTL-001',
            'max_stock' => 5,
        ]);
        $this->assertDatabaseHas('raw_materials', [
            'code' => 'KTL-002',
            'max_stock' => 5,
        ]);
        $this->assertDatabaseHas('raw_materials', [
            'code' => 'KTL-003',
            'name' => 'Pentol Bakso & Tahu Bakso',
            'stock' => 0,
            'max_stock' => 5,
        ]);
        $this->assertDatabaseHas('raw_materials', [
            'code' => 'KTL-017',
            'name' => 'Sachet Utuh (Kopi, Teh, NutriSari, Pop Ice)',
            'stock' => 0,
        ]);
    }

    public function test_shelf_life_page_marks_old_chilled_stock_and_reheat_reminder(): void
    {
        $this->travelTo(Carbon::parse('2026-10-28 12:00:00'));
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();
        $material->update(['stock' => 9]);
        StorageBatch::create([
            'raw_material_id' => $material->id,
            'storage_location' => 'chiller',
            'quantity' => 3,
            'remaining_quantity' => 3,
            'stored_at' => now()->subHours(60),
        ]);
        StorageBatch::create([
            'raw_material_id' => $material->id,
            'storage_location' => 'chiller',
            'quantity' => 3,
            'remaining_quantity' => 3,
            'stored_at' => now()->subHours(80),
        ]);
        StorageBatch::create([
            'raw_material_id' => $material->id,
            'storage_location' => 'freezer',
            'quantity' => 3,
            'remaining_quantity' => 3,
            'stored_at' => now()->subDays(70),
        ]);

        $this->get(route('shelf-life.index'))
            ->assertOk()
            ->assertSeeText('Segera gunakan')
            ->assertSeeText('Lewat batas aman')
            ->assertSeeText('Panaskan merata sebelum disajikan')
            ->assertSeeText('freezer penuh tetap menjaga keamanan');
    }

    public function test_new_stock_in_for_a_catalogued_material_creates_an_age_tracked_batch(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();
        $user = User::create([
            'name' => 'Pengelola',
            'email' => 'stok-baru@example.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->post(route('stock-transactions.store'), [
                'raw_material_id' => $material->id,
                'type' => 'in',
                'quantity' => 4,
                'transaction_date' => today()->toDateString(),
                'storage_location' => 'freezer',
                'stored_at' => now()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('stock-transactions.index'));

        $this->assertDatabaseHas('raw_materials', [
            'id' => $material->id,
            'stock' => 4,
        ]);
        $this->assertDatabaseHas('storage_batches', [
            'raw_material_id' => $material->id,
            'storage_location' => 'freezer',
            'quantity' => 4,
            'remaining_quantity' => 4,
        ]);
    }

    public function test_stock_out_consumes_the_oldest_tracked_batch_first(): void
    {
        $this->travelTo(Carbon::parse('2026-10-28 12:00:00'));
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();
        $material->update(['stock' => 10]);
        StorageBatch::create([
            'raw_material_id' => $material->id,
            'storage_location' => 'chiller',
            'quantity' => 4,
            'remaining_quantity' => 4,
            'stored_at' => now()->subDays(2),
        ]);
        StorageBatch::create([
            'raw_material_id' => $material->id,
            'storage_location' => 'chiller',
            'quantity' => 6,
            'remaining_quantity' => 6,
            'stored_at' => now()->subDay(),
        ]);
        $user = User::create([
            'name' => 'Pengelola',
            'email' => 'stok-keluar@example.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->post(route('stock-transactions.store'), [
                'raw_material_id' => $material->id,
                'type' => 'out',
                'quantity' => 3,
                'transaction_date' => today()->toDateString(),
            ])
            ->assertRedirect(route('stock-transactions.index'));

        $this->assertSame(
            [1, 6],
            StorageBatch::whereBelongsTo($material)->orderBy('stored_at')->pluck('remaining_quantity')->all()
        );
        $this->assertDatabaseHas('raw_materials', [
            'id' => $material->id,
            'stock' => 7,
        ]);
    }

    public function test_unsupported_freezer_storage_is_rejected_for_opened_drink_sachets(): void
    {
        $material = RawMaterial::where('code', 'KTL-018')->firstOrFail();
        $material->update(['stock' => 2]);

        $this->from(route('shelf-life.index'))
            ->post(route('shelf-life.batches.store'), [
                'raw_material_id' => $material->id,
                'quantity' => 1,
                'storage_location' => 'freezer',
                'stored_at' => now()->subHour()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('shelf-life.index'))
            ->assertSessionHasErrors('storage_location');

        $this->assertDatabaseCount('storage_batches', 0);
    }

    public function test_registering_existing_stock_tracks_its_age_without_increasing_inventory(): void
    {
        $this->travelTo(Carbon::parse('2026-10-28 12:00:00'));
        $material = RawMaterial::where('code', 'KTL-017')->firstOrFail();
        $material->update(['stock' => 12]);

        $this->post(route('shelf-life.batches.store'), [
            'raw_material_id' => $material->id,
            'quantity' => 5,
            'storage_location' => 'room',
            'stored_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('shelf-life.index'));

        $this->assertDatabaseHas('raw_materials', [
            'id' => $material->id,
            'stock' => 12,
        ]);
        $this->assertDatabaseHas('storage_batches', [
            'raw_material_id' => $material->id,
            'quantity' => 5,
            'remaining_quantity' => 5,
            'storage_location' => 'room',
        ]);
    }

    public function test_registering_more_than_untracked_stock_is_rejected(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();
        $material->update(['stock' => 2]);

        $this->from(route('shelf-life.index'))
            ->post(route('shelf-life.batches.store'), [
                'raw_material_id' => $material->id,
                'quantity' => 3,
                'storage_location' => 'chiller',
                'stored_at' => now()->subHour()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('shelf-life.index'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('storage_batches', 0);
        $this->assertDatabaseHas('raw_materials', [
            'id' => $material->id,
            'stock' => 2,
        ]);
    }

    public function test_supplier_can_be_created_and_its_name_is_html_escaped(): void
    {
        $this->post(route('suppliers.store'), [
            'name' => '<script>alert(1)</script>',
            'category' => 'Sayuran',
            'contact_name' => 'Bu Tani',
            'phone' => '08123456789',
            'delivery_schedule' => 'Senin-Sabtu',
        ])->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', [
            'name' => '<script>alert(1)</script>',
            'is_active' => true,
        ]);

        $this->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_stock_out_is_rejected_without_changing_stock_when_quantity_exceeds_available(): void
    {
        Category::create(['name' => 'Bahan pokok']);
        $material = RawMaterial::create([
            'category_id' => 1,
            'name' => 'Beras',
            'code' => 'BB005',
            'stock' => 2,
            'minimum_stock' => 1,
            'unit' => 'kg',
            'price' => 15000,
        ]);
        $user = User::create([
            'name' => 'Pengelola',
            'email' => 'stok@example.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->from(route('stock-transactions.create'))
            ->post(route('stock-transactions.store'), [
                'raw_material_id' => $material->id,
                'type' => 'out',
                'quantity' => 3,
                'transaction_date' => '2026-10-28',
            ])
            ->assertRedirect(route('stock-transactions.create'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('raw_materials', [
            'id' => $material->id,
            'stock' => 2,
        ]);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_monthly_report_groups_purchase_value_by_assigned_supplier(): void
    {
        $this->travelTo(Carbon::parse('2026-10-28 09:00:00'));
        Category::create(['name' => 'Bahan pokok']);
        $supplier = Supplier::create([
            'name' => 'Toko Sembako',
            'category' => 'Bahan pokok',
            'phone' => '08123456789',
        ]);
        $material = RawMaterial::create([
            'category_id' => 1,
            'supplier_id' => $supplier->id,
            'name' => 'Beras',
            'code' => 'BB004',
            'stock' => 12,
            'minimum_stock' => 5,
            'unit' => 'kg',
            'price' => 15000,
        ]);
        $user = User::create([
            'name' => 'Pengelola',
            'email' => 'pengelola@example.test',
            'password' => 'password',
        ]);
        StockTransaction::create([
            'raw_material_id' => $material->id,
            'user_id' => $user->id,
            'type' => 'in',
            'quantity' => 4,
            'previous_stock' => 8,
            'current_stock' => 12,
            'price' => 15000,
            'transaction_date' => '2026-10-15',
        ]);

        $this->get(route('monthly-report', ['month' => '2026-10']))
            ->assertOk()
            ->assertSeeText('Toko Sembako')
            ->assertSeeText('Rp60.000')
            ->assertSeeText('1 transaksi');
    }
}
