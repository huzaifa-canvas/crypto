<?php
namespace App\Http\Controllers;

use App\Models\CourseSession;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseSessionController extends Controller
{
    public function store(Request $request, $courseId)
    {
        $request->validate([
            // module isi course ka hona chahiye
            'module_id' => ['required', Rule::exists('course_modules', 'id')->where('course_id', $courseId)],
            'title' => 'required|string|max:255',
            'file_path' => 'nullable|file',
            'duration_minutes' => 'nullable|numeric|min:0|max:1440',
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
            'duration_seconds' => $this->durationSeconds($request),
        ]);

        return back()->with('success', 'Session added successfully.');
    }

    public function update(Request $request, CourseSession $session)
    {
        $request->validate([
            'module_id' => ['sometimes', 'required', Rule::exists('course_modules', 'id')->where('course_id', $session->course_id)],
            'title' => 'required|string|max:255',
            'duration_minutes' => 'nullable|numeric|min:0|max:1440',
        ]);

        $data = $request->only('title', 'description', 'module_id');

        if ($request->hasFile('file_path')) {
            CourseSession::deleteFile($session->file_path); // purani file replace
            $file = $request->file('file_path');
            $data['file_path'] = $file->store('course_content', 'public');
            $data['mime_type'] = $file->getMimeType();
        }

        if ($request->has('duration_minutes')) {
            $data['duration_seconds'] = $this->durationSeconds($request);
        }

        $session->update($data);

        return back()->with('success', 'Session updated successfully.');
    }

    public function destroy(CourseSession $session)
    {
        $session->delete();
        return back()->with('success', 'Session deleted successfully.');
    }

    /** "12.5" minutes → 750 seconds. Khali = null. */
    private function durationSeconds(Request $request): ?int
    {
        return $request->filled('duration_minutes')
            ? (int) round((float) $request->input('duration_minutes') * 60)
            : null;
    }
}
