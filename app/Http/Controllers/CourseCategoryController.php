<?php

namespace App\Http\Controllers;

use App\Models\CourseCategorie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CourseCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = CourseCategorie::withCount('courses')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);

        if ($r->hasFile('image')) {
            $data['image_path'] = $r->file('image')->store('categories', 'public');
        }

        CourseCategorie::create($data);

        return redirect()->route('categories.index')->with('success', 'Category created successfully.');
    }

    public function edit(CourseCategorie $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $r, CourseCategorie $category)
    {
        $data = $this->validated($r, $category);

        if ($r->hasFile('image')) {
            if ($category->image_path) {
                Storage::disk('public')->delete($category->image_path);
            }
            $data['image_path'] = $r->file('image')->store('categories', 'public');
        }

        $category->update($data);

        return redirect()->route('categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(CourseCategorie $category)
    {
        $category->delete();

        return back()->with('success', 'Category deleted successfully.');
    }

    private function validated(Request $r, ?CourseCategorie $category = null): array
    {
        if (! $r->filled('slug') && $r->filled('title')) {
            $r->merge(['slug' => Str::slug($r->title)]);
        }

        $data = $r->validate([
            'title' => 'required|string|max:191',
            'slug' => 'required|alpha_dash|max:191|unique:course_categories,slug' . ($category ? ',' . $category->id : ''),
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:4096',
        ]);

        unset($data['image']);
        $data['status'] = $r->boolean('status');

        return $data;
    }
}
