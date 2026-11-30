<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;

/** Privacy policy, terms, help: app GET /pages/{slug} se dikhati hai. */
class PageController extends Controller
{
    public function index()
    {
        $pages = Page::orderBy('title')->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $data = $request->validate([
            'title'   => 'required|string|max:191',
            'content' => 'nullable|string|max:100000',
        ]);

        $data['status'] = $request->boolean('status');
        $page->update($data);

        return redirect()->route('admin.pages.index')->with('success', "\"{$page->title}\" updated.");
    }
}
