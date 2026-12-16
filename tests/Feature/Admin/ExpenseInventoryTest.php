<?php

use App\Models\Booking;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    openClinic('2026-12-15 11:00');
    Storage::fake('local');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function expense(array $overrides = [])
{
    return test()->post('/admin/expenses', $overrides + [
        'date' => '2026-12-15', 'category' => 'supplies', 'description' => 'Gloves and masks', 'amount' => 2400, 'method' => 'cash',
    ]);
}

it('records expenses and shows the month net of sales', function () {
    $this->post('/admin/bookings/'.Booking::factory()->create()->id.'/payments', ['amount' => 5000, 'method' => 'cash']);
    expense(['receipt' => UploadedFile::fake()->image('receipt.jpg')])->assertSessionHasNoErrors();
    expense(['category' => 'utilities', 'amount' => 1000, 'description' => 'Electricity']);
    expense(['date' => '2026-11-30', 'amount' => 999]);

    $expense = Expense::where('amount', 2400)->sole();
    expect($expense->recorded_by)->toBe($this->admin->id);
    $this->get("/admin/expenses/{$expense->id}/receipt")->assertOk();

    $this->get('/admin/expenses?month=2026-12')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('totals', ['expenses' => 3400, 'income' => 5000, 'net' => 1600])
        ->where('byCategory.0.name', 'Dental supplies')
        ->has('expenses.data', 2));
    $this->get('/admin/expenses?month=2026-12&category=utilities')->assertInertia(fn (AssertableInertia $page) => $page->has('expenses.data', 1));
    $this->get('/admin/sales')->assertInertia(fn (AssertableInertia $page) => $page->where('totals.expenses', 3400));
});

it('edits and deletes an expense with its receipt', function () {
    expense(['receipt' => UploadedFile::fake()->create('receipt.pdf', 50, 'application/pdf')]);
    $expense = Expense::sole();
    Storage::disk('local')->assertExists($expense->receipt_path);

    $this->put("/admin/expenses/{$expense->id}", ['date' => '2026-12-14', 'category' => 'laboratory', 'description' => 'Crown', 'amount' => 3000, 'method' => 'gcash'])
        ->assertSessionHasNoErrors();
    expect($expense->fresh())->amount->toBe(3000)->receipt_path->toBe($expense->receipt_path);

    $this->delete("/admin/expenses/{$expense->id}")->assertSessionHasNoErrors();
    $this->assertDatabaseCount('expenses', 0);
    Storage::disk('local')->assertMissing($expense->receipt_path);
});

it('checks expense fields', function (array $bad, string $field) {
    expense($bad)->assertSessionHasErrors($field);
})->with([
    [['amount' => 0], 'amount'], [['amount' => '1.5'], 'amount'], [['category' => 'snacks'], 'category'],
    [['description' => ''], 'description'], [['receipt' => UploadedFile::fake()->create('x.exe', 10)], 'receipt'],
]);

it('keeps expenses away from staff', function () {
    $this->actingAs(User::factory()->create());
    $this->get('/admin/expenses')->assertForbidden();
    expense()->assertForbidden();
});

it('tracks stock in and out, and never below zero', function () {
    $this->post('/admin/inventory', ['name' => 'Lidocaine', 'unit' => 'cartridge', 'quantity' => 50, 'reorder_level' => 20, 'unit_cost' => 30, 'is_active' => true])
        ->assertSessionHasNoErrors();
    $item = InventoryItem::sole();

    $this->actingAs(User::factory()->create());
    $this->post("/admin/inventory/{$item->id}/stock", ['reason' => 'used', 'quantity' => 35])->assertSessionHasNoErrors();
    $this->post("/admin/inventory/{$item->id}/stock", ['reason' => 'used', 'quantity' => 20])->assertSessionHasErrors(['quantity' => 'Only 15 cartridge on hand.']);
    $this->post("/admin/inventory/{$item->id}/stock", ['reason' => 'adjusted', 'quantity' => -2, 'note' => 'Recount'])->assertSessionHasNoErrors();

    expect($item->fresh()->quantity)->toBe(13);
    expect($item->movements()->orderBy('id')->pluck('balance')->all())->toBe([50, 15, 13]);

    $this->get('/admin/inventory')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('items.0.low', true)->where('stockValue', 390)->where('canManage', false)->has('movements', 3));
    $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->where('lowStock.0.name', 'Lidocaine'));
});

it('lets only admins add or change items, and keeps the count to movements', function () {
    $item = InventoryItem::create(['name' => 'Gloves', 'unit' => 'box', 'quantity' => 4]);
    $this->put("/admin/inventory/{$item->id}", ['name' => 'Nitrile gloves', 'unit' => 'box', 'quantity' => 99, 'reorder_level' => 2, 'is_active' => true])
        ->assertSessionHasNoErrors();
    expect($item->fresh())->name->toBe('Nitrile gloves')->quantity->toBe(4);

    $this->actingAs(User::factory()->create());
    $this->post('/admin/inventory', ['name' => 'X', 'unit' => 'pcs', 'reorder_level' => 0, 'is_active' => true])->assertForbidden();
    $this->put("/admin/inventory/{$item->id}", [])->assertForbidden();
});
