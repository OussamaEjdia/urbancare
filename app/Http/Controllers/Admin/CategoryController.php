<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->with('defaultDepartment')
            ->withCount('reports')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $departments = Department::query()->active()->orderBy('name')->get();

        return view('admin.categories.index', compact('categories', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:40'],
            'color' => ['required', 'string', 'max:20'],
            'default_department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $category = Category::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?? 'alert',
            'color' => $validated['color'],
            'default_department_id' => $validated['default_department_id'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        AuditLog::record('admin.category_created', $category, [], $request->user(), $request);

        return back()->with('success', __('Category added successfully.'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:40'],
            'color' => ['required', 'string', 'max:20'],
            'default_department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?? 'alert',
            'color' => $validated['color'],
            'default_department_id' => $validated['default_department_id'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('admin.category_updated', $category, [], $request->user(), $request);

        return back()->with('success', __('Category updated successfully.'));
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        try {
            $deleted = DB::transaction(function () use ($category, $request): bool {
                $lockedCategory = Category::query()->lockForUpdate()->findOrFail($category->id);

                if ($lockedCategory->reports()->exists()) {
                    return false;
                }

                AuditLog::record(
                    'admin.category_deleted',
                    $lockedCategory,
                    ['name' => $lockedCategory->name],
                    $request->user(),
                    $request,
                );

                return (bool) $lockedCategory->delete();
            });
        } catch (QueryException) {
            return back()->with('warning', __('This category could not be deleted because it is still in use. Reassign its reports first.'));
        }

        if (! $deleted) {
            return back()->with('warning', __('This category is used by existing reports and cannot be deleted. Reassign those reports first.'));
        }

        return back()->with('success', __('Category deleted successfully.'));
    }
}
