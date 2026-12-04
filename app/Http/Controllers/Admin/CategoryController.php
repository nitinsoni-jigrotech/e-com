<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly CacheService $cache) {}

    public function index(): View
    {
        $all = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $tree = $this->buildTree($all);

        return view('admin.categories.index', compact('tree'));
    }

    public function create(Request $request): View
    {
        $parentOptions = $this->flatOptions(Category::query()->orderBy('sort_order')->orderBy('name')->get());

        return view('admin.categories.form', [
            'category' => new Category([
                'parent_id' => $request->integer('parent_id') ?: null,
                'is_active' => true,
                'sort_order' => 0,
            ]),
            'parentOptions' => $parentOptions,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        Category::create($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.categories.index')->with('status', 'Category created successfully.');
    }

    public function edit(Category $category): View
    {
        $all = Category::query()->orderBy('sort_order')->orderBy('name')->get();
        $excludedIds = $this->descendantIds($all, $category->id);
        $excludedIds[] = $category->id;

        $parentOptions = $this->flatOptions($all, null, 0, $excludedIds);

        return view('admin.categories.form', compact('category', 'parentOptions'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($parentId !== null) {
            $all = Category::query()->get();
            $blocked = $this->descendantIds($all, $category->id);
            $blocked[] = $category->id;

            if (in_array($parentId, $blocked, true)) {
                return back()->withInput()->withErrors([
                    'parent_id' => 'A category cannot be placed inside itself or its own subcategory.',
                ]);
            }
        }

        $data['parent_id'] = $parentId;
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        $category->update($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.categories.index')->with('status', 'Category updated successfully.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            return back()->with('error', 'Cannot delete category with subcategories. Remove or move child categories first.');
        }

        if ($category->products()->exists()) {
            return back()->with('error', 'Cannot delete category that has assigned products.');
        }

        $category->delete();
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted.');
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return Collection<int, Category>
     */
    private function buildTree(Collection $categories, ?int $parentId = null): Collection
    {
        return $categories
            ->where('parent_id', $parentId)
            ->values()
            ->each(function (Category $category) use ($categories): void {
                $category->setRelation('children', $this->buildTree($categories, $category->id));
            });
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @param  array<int, int>  $excludedIds
     * @return array<int, string>
     */
    private function flatOptions(Collection $categories, ?int $parentId = null, int $depth = 0, array $excludedIds = []): array
    {
        $options = [];
        $prefix = $depth > 0 ? str_repeat('— ', $depth) : '';

        foreach ($categories->where('parent_id', $parentId) as $cat) {
            if (in_array($cat->id, $excludedIds, true)) {
                continue;
            }
            $options[$cat->id] = $prefix . $cat->name;
            $options += $this->flatOptions($categories, $cat->id, $depth + 1, $excludedIds);
        }

        return $options;
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return array<int, int>
     */
    private function descendantIds(Collection $categories, int $parentId): array
    {
        $ids = [];
        foreach ($categories->where('parent_id', $parentId) as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $this->descendantIds($categories, $child->id));
        }

        return $ids;
    }
}
