<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseModule;
use Illuminate\Http\Request;

class CourseModuleController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'sort_order' => 'integer'
        ]);

        $course->modules()->create([
            'title' => $request->title,
            'sort_order' => $request->sort_order ?? 0
        ]);

        return back()->with('success', 'Module created successfully.');
    }

    public function update(Request $request, CourseModule $module)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'sort_order' => 'integer'
        ]);

        $module->update($request->all());

        return back()->with('success', 'Module updated successfully.');
    }

    public function destroy(CourseModule $module)
    {
        $module->delete();
        return back()->with('success', 'Module deleted successfully.');
    }
}
