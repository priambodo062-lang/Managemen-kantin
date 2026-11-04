<?php

namespace Tests\Feature;

use App\Models\RawMaterial;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class StockTransactionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_stock_transaction_is_recorded_without_an_authenticated_user(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();

        $this->post(route('stock-transactions.store'), [
            'raw_material_id' => $material->id,
            'type' => 'in',
            'quantity' => 2,
            'transaction_date' => today()->toDateString(),
            'storage_location' => 'chiller',
            'stored_at' => now()->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('stock-transactions.index'));

        $operator = User::query()->firstOrFail();

        $this->assertDatabaseHas('stock_transactions', [
            'raw_material_id' => $material->id,
            'user_id' => $operator->id,
            'type' => 'in',
            'quantity' => 2,
        ]);
    }

    public function test_stock_history_uses_indonesian_dates_and_pagination_text(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();
        $operator = User::query()->create([
            'name' => 'Pengelola',
            'email' => 'pengelola@example.test',
            'password' => 'password',
        ]);

        foreach (range(1, 16) as $index) {
            StockTransaction::create([
                'raw_material_id' => $material->id,
                'user_id' => $operator->id,
                'type' => 'in',
                'quantity' => $index,
                'previous_stock' => $index - 1,
                'current_stock' => $index,
                'price' => $material->price,
                'transaction_date' => '2026-11-04',
            ]);
        }

        $this->get(route('stock-transactions.index'))
            ->assertOk()
            ->assertSeeText('04 November 2026')
            ->assertSeeText('Menampilkan')
            ->assertSeeText('hasil');

        $this->assertSame('Menampilkan', __('Showing'));
        $this->assertSame('hasil', __('results'));
    }

    public function test_stock_transaction_detail_page_is_available(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();
        $operator = User::query()->create([
            'name' => 'Pengelola',
            'email' => 'detail@example.test',
            'password' => 'password',
        ]);
        $transaction = StockTransaction::create([
            'raw_material_id' => $material->id,
            'user_id' => $operator->id,
            'type' => 'in',
            'quantity' => 2,
            'previous_stock' => 0,
            'current_stock' => 2,
            'price' => $material->price,
            'transaction_date' => '2026-11-04',
        ]);

        $this->get(route('stock-transactions.show', $transaction))
            ->assertOk()
            ->assertSeeText('Detail Transaksi Stok')
            ->assertSeeText('04 November 2026');
    }

    public function test_category_detail_page_is_available(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();

        $this->get(route('categories.show', $material->category))
            ->assertOk()
            ->assertSeeText($material->category->name)
            ->assertSeeText($material->name);
    }

    public function test_adjustment_can_set_stock_to_zero(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();
        $material->update(['stock' => 4]);

        $this->post(route('stock-transactions.store'), [
            'raw_material_id' => $material->id,
            'type' => 'adjustment',
            'quantity' => 0,
            'transaction_date' => today()->toDateString(),
        ])->assertRedirect(route('stock-transactions.index'));

        $this->assertDatabaseHas('raw_materials', [
            'id' => $material->id,
            'stock' => 0,
        ]);
        $this->assertDatabaseHas('stock_transactions', [
            'raw_material_id' => $material->id,
            'type' => 'adjustment',
            'quantity' => 0,
            'previous_stock' => 4,
            'current_stock' => 0,
        ]);
    }

    public function test_validation_messages_are_written_in_indonesian(): void
    {
        $this->from(route('stock-transactions.create'))
            ->post(route('stock-transactions.store'), [])
            ->assertRedirect(route('stock-transactions.create'))
            ->assertSessionHasErrors([
                'raw_material_id' => 'Bahan baku wajib diisi.',
                'type' => 'Tipe transaksi wajib diisi.',
                'quantity' => 'Jumlah wajib diisi.',
                'transaction_date' => 'Tanggal transaksi wajib diisi.',
            ]);
    }

    public function test_future_transaction_date_is_rejected_with_indonesian_message(): void
    {
        $material = RawMaterial::where('code', 'KTL-003')->firstOrFail();

        $this->from(route('stock-transactions.create'))
            ->post(route('stock-transactions.store'), [
                'raw_material_id' => $material->id,
                'type' => 'in',
                'quantity' => 1,
                'transaction_date' => today()->addDay()->toDateString(),
                'storage_location' => 'chiller',
                'stored_at' => now()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('stock-transactions.create'))
            ->assertSessionHasErrors([
                'transaction_date' => 'Tanggal transaksi tidak boleh melebihi hari ini.',
            ]);

        $this->assertDatabaseCount('stock_transactions', 0);
    }
}
