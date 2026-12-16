<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Payment;
use App\Support\ImageStore;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m'], 'category' => ['nullable', Rule::enum(ExpenseCategory::class)]]);
        $month = isset($data['month']) ? CarbonImmutable::parse("{$data['month']}-01") : today()->startOfMonth();
        $range = [$month->toDateString(), $month->endOfMonth()->toDateString()];
        $spent = (int) Expense::whereBetween('date', $range)->sum('amount');
        $income = (int) Payment::valid()->whereBetween('paid_at', [$month, $month->endOfMonth()])->sum('amount');

        return Inertia::render('Admin/Expenses', [
            'month' => $month->format('Y-m'),
            'previous' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
            'category' => $data['category'] ?? null,
            'totals' => ['expenses' => $spent, 'income' => $income, 'net' => $income - $spent],
            'categories' => ExpenseCategory::options(),
            'methods' => PaymentMethod::options(),
            'byCategory' => Expense::whereBetween('date', $range)->toBase()
                ->selectRaw('category, sum(amount) as total, count(*) as items')->groupBy('category')->orderByDesc('total')->get()
                ->map(fn (object $row) => ['name' => ExpenseCategory::from($row->category)->label(), 'total' => (int) $row->total, 'count' => (int) $row->items]),
            'expenses' => Expense::with('recorder')->whereBetween('date', $range)
                ->when($data['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
                ->orderByDesc('date')->orderByDesc('id')->paginate(20)->withQueryString()
                ->through(fn (Expense $expense) => [
                    ...$expense->only(['id', 'description', 'amount', 'payee', 'reference']),
                    'date' => $expense->date->toDateString(),
                    'category' => $expense->category->value,
                    'categoryLabel' => $expense->category->label(),
                    'method' => $expense->method->value,
                    'methodLabel' => $expense->method->label(),
                    'receipt' => $expense->receipt_path ? "/admin/expenses/{$expense->id}/receipt" : null,
                    'by' => $expense->recorder?->name,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $expense = new Expense(['recorded_by' => $request->user()?->id]);
        $this->save($expense, $request);

        return back()->with('success', '₱'.number_format($expense->amount).' added to expenses.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $this->save($expense, $request);

        return back()->with('success', 'Expense saved.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        ImageStore::delete($expense->receipt_path, 'local');
        $expense->delete();

        return back()->with('success', 'Expense deleted.');
    }

    public function receipt(Expense $expense): StreamedResponse
    {
        abort_unless($expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path), 404);

        return Storage::disk('local')->response($expense->receipt_path, headers: ['Cache-Control' => 'private, max-age=86400']);
    }

    private function save(Expense $expense, Request $request): void
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today()->addYear()->toDateString()],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'integer', 'between:1,10000000'],
            'payee' => ['nullable', 'string', 'max:100'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:60'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
            'remove_receipt' => ['nullable', 'boolean'],
        ]);
        $old = $expense->receipt_path;
        $expense->fill(Arr::except($data, ['receipt', 'remove_receipt']));

        if ($file = $request->file('receipt')) {
            // Kept as sent: a receipt may be a PDF, and the original is the proof.
            $expense->receipt_path = $file->store('receipts/'.now()->format('Y-m'), 'local');
        } elseif ($request->boolean('remove_receipt')) {
            $expense->receipt_path = null;
        }

        $expense->save();

        if ($old && $old !== $expense->receipt_path) {
            ImageStore::delete($old, 'local');
        }
    }
}
