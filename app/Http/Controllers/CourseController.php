<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseCategorie;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $courses = Course::with('category')
            ->withCount(['bookings', 'modules'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('author', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status === 'active'))
            ->when(in_array($request->type, ['free', 'paid'], true), fn ($q) => $q->where('is_free', $request->type === 'free'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $cats = CourseCategorie::orderBy('title')->get();

        $counts = [
            'all' => Course::count(),
            'active' => Course::where('status', true)->count(),
            'draft' => Course::where('status', false)->count(),
            'featured' => Course::where('featured', true)->count(),
        ];

        return view('courses.index', compact('courses', 'cats', 'counts'));
    }

    public function create()
    {
        $cats = CourseCategorie::orderBy('title')->get();

        return view('courses.create', compact('cats'));
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);

        if ($r->hasFile('feature_image')) {
            $data['feature_image'] = $r->file('feature_image')->store('courses', 'public');
        }

        if ($r->hasFile('preview_video')) {
            $data['preview_video'] = $this->storePreviewVideo($r->file('preview_video'));
        }

        $course = Course::create($data);

        if ($course->status) {
            $this->notifyNewCourse($course);
        }

        return redirect()->route('courses.index')->with('success', 'Course created successfully.');
    }

    public function show(Course $course)
    {
        $course->load(['modules.sessions', 'modules.quiz' => fn ($q) => $q->withCount('questions'), 'category'])->loadCount('bookings');

        return view('courses.show', compact('course'));
    }

    public function edit(Course $course)
    {
        $cats = CourseCategorie::orderBy('title')->get();

        return view('courses.edit', compact('course', 'cats'));
    }

    public function update(Request $r, Course $course)
    {
        $data = $this->validated($r, $course);

        if ($r->hasFile('feature_image')) {
            if ($course->feature_image) {
                Storage::disk('public')->delete($course->feature_image);
            }
            $data['feature_image'] = $r->file('feature_image')->store('courses', 'public');
        }

        if ($r->hasFile('preview_video')) {
            $this->deletePreviewVideo($course->preview_video);
            $data['preview_video'] = $this->storePreviewVideo($r->file('preview_video'));
        } elseif ($r->boolean('remove_preview_video')) {
            $this->deletePreviewVideo($course->preview_video);
            $data['preview_video'] = null;
        }

        $wasPublished = (bool) $course->status;

        $course->update($data);

        // Draft → Published: users ko "New course available" notification
        if (! $wasPublished && $course->status) {
            $this->notifyNewCourse($course);
        }

        return redirect()->route('courses.index')->with('success', 'Course updated successfully.');
    }

    public function destroy(Course $course)
    {
        $preview = $course->preview_video;
        $image = $course->feature_image;
        $course->delete(); // modules + sessions + unki files Course model hata deta hai
        $this->deletePreviewVideo($preview);
        if ($image && str_starts_with($image, 'courses/')) {
            Storage::disk('public')->delete($image);
        }

        return back()->with('success', 'Course deleted successfully.');
    }

    /**
     * Shared validation for create/update. Checkboxes are normalised to real booleans
     * (an unchecked box is simply missing from the request).
     */
    private function validated(Request $r, ?Course $course = null): array
    {
        if (! $r->filled('slug') && $r->filled('name')) {
            $r->merge(['slug' => Str::slug($r->name)]);
        }

        // Free course ki price hamesha 0 (form Free par price field khali/disabled bhejta hai)
        if ($r->boolean('is_free')) {
            $r->merge(['price' => 0]);
        }

        $data = $r->validate([
            'name' => 'required|string|max:191',
            'slug' => 'required|alpha_dash|max:191|unique:courses,slug' . ($course ? ',' . $course->id : ''),
            'category_id' => 'nullable|exists:course_categories,id',
            'author' => 'nullable|string|max:191',
            // App Store / Play price tiers: $5 steps (bca_5 ... bca_1000). 0 = free.
            'price' => ['required', 'numeric', 'min:0', function ($attr, $value, $fail) use ($r) {
                if (! $r->boolean('is_free') && (float) $value <= 0) {
                    $fail('A paid course needs a price. Choose Free for a free course.');
                } elseif (!\App\Services\Payments\PriceTiers::isValidPrice((float) $value)) {
                    $fail('Price must be 0 (free) or a multiple of $' . \App\Services\Payments\PriceTiers::step() . ' up to $' . \App\Services\Payments\PriceTiers::max() . ' (in-app purchase price steps).');
                }
            }],
            'description' => 'nullable|string',
            'is_free' => 'required|boolean', // 1 = Free, 0 = Paid
            'feature_image' => 'nullable|image|max:4096',
            'what_you_learn' => 'nullable|string|max:10000',
            'preview_video' => 'nullable|file|mimes:mp4,mov,webm|max:204800',
        ]);

        // Files alag handle hoti hain; what_you_learn $data mein hi rehta hai
        unset($data['feature_image'], $data['preview_video']);
        $data['is_free'] = $r->boolean('is_free');
        $data['featured'] = $r->boolean('featured');
        $data['status'] = $r->boolean('status');

        return $data;
    }

    /** Preview video → public/uploads/courses/previews (relative path save hota hai). */
    private function storePreviewVideo(UploadedFile $file): string
    {
        $dir = 'uploads/courses/previews';
        $name = now()->format('YmdHis') . '_' . Str::random(10) . '.' . ($file->extension() ?: $file->getClientOriginalExtension());
        $file->move(public_path($dir), $name);

        return $dir . '/' . $name;
    }

    private function deletePreviewVideo(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/courses/previews/')) {
            File::delete(public_path($path));
        }
    }

    /** Sab app users (admins nahi) ko naye course ki notification. */
    private function notifyNewCourse(Course $course): void
    {
        $image = $course->feature_image ? 'storage/' . $course->feature_image : null;

        User::where('role', User::ROLE_USER)->chunkById(200, function ($users) use ($course, $image) {
            Notification::send($users, new AppNotification(
                'courses',
                'new_course',
                'New course available!',
                "{$course->name} is now live",
                ['course_id' => $course->id],
                $image
            ));
        });
    }
}
