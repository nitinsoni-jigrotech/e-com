<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\HtmlSanitizer;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(Page $page, HtmlSanitizer $sanitizer): View
    {
        if (! $page->is_published) {
            abort(404);
        }

        $safeContent = $sanitizer->sanitize($page->content);

        return view('pages.show', [
            'page' => $page,
            'safeContent' => $safeContent,
        ]);
    }
}
