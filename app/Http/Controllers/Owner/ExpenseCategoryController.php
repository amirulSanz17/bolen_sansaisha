<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreExpenseCategoryRequest;
use App\Http\Requests\Owner\UpdateExpenseCategoryRequest;
use App\Models\ExpenseCategory;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ExpenseCategoryController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLog) {}

    public function store(StoreExpenseCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', ExpenseCategory::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $category = ExpenseCategory::create([
                ...$validated,
                'sort_order' => $validated['sort_order'] ?? ((int) ExpenseCategory::max('sort_order') + 1),
            ]);

            $this->activityLog->log(
                'expense_category.created',
                "Menambahkan kategori pengeluaran: {$category->name}",
                $category,
                $category->only(['name', 'is_active', 'sort_order'])
            );
        });

        return redirect()->route('owner.expenses.index')
            ->with('success', 'Kategori pengeluaran berhasil ditambahkan.');
    }

    public function update(
        UpdateExpenseCategoryRequest $request,
        ExpenseCategory $expenseCategory
    ): RedirectResponse {
        Gate::authorize('update', $expenseCategory);

        $validated = $request->validated();

        DB::transaction(function () use ($expenseCategory, $validated): void {
            $previousValues = $expenseCategory->only(['name', 'is_active', 'sort_order']);
            $expenseCategory->update($validated);

            $this->activityLog->log(
                'expense_category.updated',
                "Memperbarui kategori pengeluaran: {$expenseCategory->name}",
                $expenseCategory,
                [
                    'before' => $previousValues,
                    'after' => $expenseCategory->only(['name', 'is_active', 'sort_order']),
                ]
            );
        });

        return redirect()->route('owner.expenses.index')
            ->with('success', 'Kategori pengeluaran berhasil diperbarui.');
    }
}
