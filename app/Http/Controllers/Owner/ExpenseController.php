<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreExpenseRequest;
use App\Http\Requests\Owner\UpdateExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLog) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Expense::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
        ]);

        $filters = [
            'search' => trim($validated['search'] ?? ''),
            'from_date' => $validated['from_date'] ?? now()->startOfMonth()->toDateString(),
            'to_date' => $validated['to_date'] ?? now()->toDateString(),
            'category_id' => isset($validated['category_id']) ? (int) $validated['category_id'] : null,
        ];

        $expenses = Expense::query()
            ->with(['category:id,name', 'user:id,name'])
            ->whereBetween('expense_date', [$filters['from_date'], $filters['to_date']])
            ->when($filters['category_id'], fn ($query) => $query->where('expense_category_id', $filters['category_id']))
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $query->where(function ($expenses) use ($filters): void {
                    $expenses->where('description', 'like', "%{$filters['search']}%")
                        ->orWhere('notes', 'like', "%{$filters['search']}%")
                        ->orWhereHas('category', fn ($categories) => $categories->where('name', 'like', "%{$filters['search']}%"));
                });
            });

        $totalFilteredExpenses = (clone $expenses)->sum('amount');

        return Inertia::render('Owner/Expenses/Index', [
            'expenses' => $expenses
                ->orderByDesc('expense_date')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString(),
            'categories' => ExpenseCategory::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'is_active', 'sort_order']),
            'activeCategories' => ExpenseCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name']),
            'filters' => $filters,
            'today' => now()->toDateString(),
            'totalFilteredExpenses' => (float) $totalFilteredExpenses,
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        Gate::authorize('create', Expense::class);

        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated): void {
            $expense = Expense::create([
                ...$validated,
                'user_id' => $request->user()->id,
            ]);

            $this->activityLog->log(
                'expense.created',
                "Mencatat pengeluaran: {$expense->description}",
                $expense,
                $expense->only(['expense_category_id', 'amount', 'description', 'expense_date', 'notes'])
            );
        });

        return redirect()->route('owner.expenses.index')
            ->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('update', $expense);

        $validated = $request->validated();

        DB::transaction(function () use ($expense, $validated): void {
            $previousValues = $expense->only([
                'expense_category_id',
                'amount',
                'description',
                'expense_date',
                'notes',
            ]);

            $expense->update($validated);

            $this->activityLog->log(
                'expense.updated',
                "Mengoreksi pengeluaran: {$expense->description}",
                $expense,
                [
                    'before' => $previousValues,
                    'after' => $expense->only([
                        'expense_category_id',
                        'amount',
                        'description',
                        'expense_date',
                        'notes',
                    ]),
                ]
            );
        });

        return redirect()->route('owner.expenses.index')
            ->with('success', 'Pengeluaran berhasil diperbarui.');
    }
}
