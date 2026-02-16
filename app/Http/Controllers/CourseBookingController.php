<?php

namespace App\Http\Controllers;

use App\Models\CourseBooking;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourseBookingController extends Controller {

    public function book(Request $r, $courseId)
    {
        $r->validate([
            'booking_date'=>'nullable|date'
        ]);

        $course = Course::findOrFail($courseId);
        $booking = CourseBooking::create([
            'course_id'=>$course->id,
            'user_id'=>Auth::id(),
            'payment_status'=>'pending',
            'booking_date'=>$r->booking_date ?? now()
        ]);

        return back()->with('success','Booked');
    }

    public function create()
    {
        $users = \App\Models\User::all();
        $courses = Course::all();
        return view('bookings.create', compact('users', 'courses'));
    }

    public function store(Request $r)
    {
        $r->validate([
            'user_id' => 'required|exists:users,id',
            'course_id' => 'required|exists:courses,id',
            'payment_status' => 'required|in:pending,paid,cancelled',
            'course_status' => 'required|in:not_started,in_progress,completed',
            'booking_date' => 'required|date'
        ]);

        CourseBooking::create($r->all());

        return redirect()->route('bookings.index')->with('success', 'Booking created successfully');
    }

    public function index(){
        $bookings = CourseBooking::with('course','user')->latest()->paginate(15);
        return view('bookings.index', compact('bookings'));
    }

    public function show(CourseBooking $booking)
    {
        return view('bookings.show', compact('booking'));
    }

    public function edit(CourseBooking $booking)
    {
        return view('bookings.edit', compact('booking'));
    }

    public function update(Request $r, CourseBooking $booking)
    {
        $r->validate([
            'payment_status' => 'required|in:pending,paid,cancelled',
            'course_status' => 'required|in:not_started,in_progress,completed',
            'progress' => 'nullable|integer|min:0|max:100'
        ]);

        $booking->update($r->all());

        return redirect()->route('bookings.index')->with('success', 'Booking updated successfully');
    }

    public function destroy(CourseBooking $booking)
    {
        $booking->delete();
        return back()->with('success', 'Booking deleted successfully');
    }
}


