<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use App\Services\CacheService;
use App\Services\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
        private readonly CacheService $cache,
    ) {}

    public function index(): View
    {
        $pages = Page::query()->orderBy('title')->paginate(20);

        return view('admin.pages.index', compact('pages'));
    }

    public function create(): View
    {
        return view('admin.pages.form', ['page' => new Page(['is_published' => true])]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['title']);
        $data['content'] = $this->sanitizer->sanitize($data['content']);
        $data['is_published'] = $request->boolean('is_published');

        Page::create($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.pages.index')->with('status', 'CMS Page created.');
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.form', compact('page'));
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['title']);
        $data['content'] = $this->sanitizer->sanitize($data['content']);
        $data['is_published'] = $request->boolean('is_published');

        $page->update($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.pages.index')->with('status', 'CMS Page updated.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.pages.index')->with('status', 'CMS Page deleted.');
    }
}
