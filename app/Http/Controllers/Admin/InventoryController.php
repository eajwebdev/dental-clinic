<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockReason;
use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Staff record what came in and what was used. Admins add and change items. */
class InventoryController extends Controller
{
    public function index(): Response
    {
        $items = InventoryItem::orderByDesc('is_active')->orderBy('category')->orderBy('name')->get();

        return Inertia::render('Admin/Inventory', [
            'items' => $items->map(fn (InventoryItem $item) => [
                ...$item->only(['id', 'name', 'category', 'unit', 'quantity', 'reorder_level', 'unit_cost', 'notes', 'is_active']),
                'low' => $item->is_active && $item->isLow(),
            ]),
            'stockValue' => $items->where('is_active', true)->sum(fn (InventoryItem $item) => max(0, $item->quantity) * (int) $item->unit_cost),
            'reasons' => StockReason::options(),
            'canManage' => Gate::allows('manage-clinic'),
            'movements' => StockMovement::with(['item', 'user'])->latest('created_at')->latest('id')->limit(25)->get()
                ->map(fn (StockMovement $movement) => [
                    'id' => $movement->id,
                    'item' => $movement->item->name,
                    'unit' => $movement->item->unit,
                    'change' => $movement->change,
                    'balance' => $movement->balance,
                    'reason' => $movement->reason->label(),
                    'note' => $movement->note,
                    'by' => $movement->user?->name,
                    'at' => $movement->created_at?->format('M j · g:i A'),
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $item = DB::transaction(function () use ($data, $request) {
            $item = InventoryItem::create([...$data, 'quantity' => 0]);
            if ($data['quantity'] > 0) {
                $this->move($item, $data['quantity'], StockReason::Received, 'Starting count', $request->user()?->id);
            }

            return $item;
        });

        return back()->with('success', "{$item->name} added.");
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        // The count only changes through stock movements, so each change has a reason.
        $item->update(collect($this->validated($request))->except('quantity')->all());

        return back()->with('success', "{$item->name} saved.");
    }

    public function stock(Request $request, InventoryItem $item): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::enum(StockReason::class)],
            'quantity' => ['required', 'integer', 'between:-100000,100000', 'not_in:0'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $reason = StockReason::from($data['reason']);
        $change = $reason->sign() === 0 ? (int) $data['quantity'] : $reason->sign() * abs((int) $data['quantity']);
        $balance = $this->move($item, $change, $reason, $data['note'] ?? null, $request->user()?->id);

        return back()->with('success', "{$item->name}: {$balance} {$item->unit} left.");
    }

    /** @throws ValidationException */
    private function move(InventoryItem $item, int $change, StockReason $reason, ?string $note, ?int $userId): int
    {
        return DB::transaction(function () use ($item, $change, $reason, $note, $userId) {
            $locked = InventoryItem::lockForUpdate()->findOrFail($item->id);
            $balance = $locked->quantity + $change;

            if ($balance < 0) {
                throw ValidationException::withMessages(['quantity' => "Only {$locked->quantity} {$locked->unit} on hand."]);
            }

            $locked->update(['quantity' => $balance]);
            StockMovement::create([
                'inventory_item_id' => $locked->id,
                'change' => $change,
                'balance' => $balance,
                'reason' => $reason,
                'note' => $note,
                'user_id' => $userId,
            ]);

            return $balance;
        });
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:20'],
            'quantity' => ['nullable', 'integer', 'between:0,100000'],
            'reorder_level' => ['required', 'integer', 'between:0,100000'],
            'unit_cost' => ['nullable', 'integer', 'between:0,10000000'],
            'notes' => ['nullable', 'string', 'max:300'],
            'is_active' => ['required', 'boolean'],
        ]);

        return [...$data, 'quantity' => (int) ($data['quantity'] ?? 0)];
    }
}
