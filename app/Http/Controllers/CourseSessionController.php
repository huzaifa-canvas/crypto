<?php
namespace App\Http\Controllers;

use App\Models\CourseSession;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseSessionController extends Controller
{
    public function store(Request $request, $courseId)
    {
        $request->validate([
            'module_id' => 'required|exists:course_modules,id',
            'title' => 'required|string|max:255',
            'file_path' => 'nullable|file',
        ]);

        $filePath = null;
        $mimeType = null;

        if ($request->hasFile('file_path')) {
            $file = $request->file('file_path');
            $filePath = $file->store('course_content', 'public');
            $mimeType = $file->getMimeType();
        }

        CourseSession::create([
            'course_id' => $courseId,
            'module_id' => $request->module_id,
            'title' => $request->title,
            'description' => $request->description,
            'file_path' => $filePath ?? '',
            'mime_type' => $mimeType ?? '',
        ]);

        return back()->with('success', 'Session added successfully.');
    }

    public function update(Request $request, CourseSession $session)
    {
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $data = $request->only('title', 'description', 'module_id');

        if ($request->hasFile('file_path')) {
            $file = $request->file('file_path');
            $data['file_path'] = $file->store('course_content', 'public');
            $data['mime_type'] = $file->getMimeType();
        }

        $session->update($data);

        return back()->with('success', 'Session updated successfully.');
    }

    public function destroy(CourseSession $session)
    {
        $session->delete();
        return back()->with('success', 'Session deleted successfully.');
    }
}
