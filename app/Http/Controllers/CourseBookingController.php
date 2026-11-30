<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourseBookingController extends Controller
{
    private const PAYMENT_STATUSES = ['pending', 'paid', 'cancelled'];
    private const COURSE_STATUSES = ['not_started', 'in_progress', 'completed'];

    public function book(Request $r, $courseId)
    {
        $r->validate([
            'booking_date' => 'nullable|date',
        ]);

        $course = Course::findOrFail($courseId);

        CourseBooking::create([
            'course_id' => $course->id,
            'user_id' => Auth::id(),
            'payment_status' => 'pending',
            'booking_date' => $r->booking_date ?? now(),
        ]);

        return back()->with('success', 'Booked');
    }

    public function index(Request $request)
    {
        $bookings = CourseBooking::with(['course', 'user'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(function ($w) use ($term, $request) {
                    $w->whereHas('user', fn ($u) => $u->where('first_name', 'like', $term)
                            ->orWhere('last_name', 'like', $term)
                            ->orWhere('email', 'like', $term))
                        ->orWhereHas('course', fn ($c) => $c->where('name', 'like', $term));

                    if (ctype_digit(ltrim($request->search, '#'))) {
                        $w->orWhere('id', ltrim($request->search, '#'));
                    }
                });
            })
            ->when(in_array($request->payment_status, self::PAYMENT_STATUSES, true), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when(in_array($request->course_status, self::COURSE_STATUSES, true), fn ($q) => $q->where('course_status', $request->course_status))
            ->when($request->filled('course'), fn ($q) => $q->where('course_id', $request->course))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('booking_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('booking_date', '<=', $request->to))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = CourseBooking::selectRaw('payment_status, COUNT(*) as total')
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status');
        $counts['all'] = $counts->sum();

        $courses = Course::orderBy('name')->get(['id', 'name']);

        return view('bookings.index', compact('bookings', 'counts', 'courses'));
    }

    public function create(Request $request)
    {
        $users = User::orderBy('first_name')->get(['id', 'first_name', 'last_name', 'email']);
        $courses = Course::orderBy('name')->get(['id', 'name', 'price']);

        return view('bookings.create', compact('users', 'courses'));
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'user_id' => 'required|exists:users,id',
            'course_id' => 'required|exists:courses,id',
            'payment_status' => 'required|in:' . implode(',', self::PAYMENT_STATUSES),
            'course_status' => 'required|in:' . implode(',', self::COURSE_STATUSES),
            'booking_date' => 'required|date',
            'progress' => 'nullable|integer|min:0|max:100',
        ]);

        $data['progress'] = $data['progress'] ?? 0;

        $booking = CourseBooking::create($data);

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking created successfully.');
    }

    public function show(CourseBooking $booking)
    {
        $booking->load(['user', 'course.category', 'payment']);

        return view('bookings.show', compact('booking'));
    }

    public function edit(CourseBooking $booking)
    {
        $booking->load(['user', 'course']);

        return view('bookings.edit', compact('booking'));
    }

    public function update(Request $r, CourseBooking $booking)
    {
        $data = $r->validate([
            'payment_status' => 'required|in:' . implode(',', self::PAYMENT_STATUSES),
            'course_status' => 'required|in:' . implode(',', self::COURSE_STATUSES),
            'progress' => 'nullable|integer|min:0|max:100',
            'booking_date' => 'nullable|date',
        ]);

        $data['progress'] = $data['progress'] ?? 0;

        $booking->update($data);

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking updated successfully.');
    }

    public function destroy(CourseBooking $booking)
    {
        $booking->delete();

        return redirect()->route('bookings.index')->with('success', 'Booking deleted successfully.');
    }
}
