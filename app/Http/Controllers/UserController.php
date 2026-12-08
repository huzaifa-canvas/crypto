<?php

namespace App\Http\Controllers;

use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::withCount('bookings')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($w) => $w->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function show(User $user)
    {
        $user->load(['bookings' => fn ($q) => $q->latest(), 'bookings.course']);

        // Quiz results: aakhri 10 attempts + ginti
        $quizAttempts = QuizAttempt::with(['course:id,name', 'module:id,title'])->where('user_id', $user->id)->latest('id')->limit(10)->get();
        $quizAttemptsCount = QuizAttempt::where('user_id', $user->id)->count();
        $quizzesPassed = QuizAttempt::where('user_id', $user->id)->where('passed', true)->distinct()->count('quiz_id');

        return view('users.show', compact('user', 'quizAttempts', 'quizAttemptsCount', 'quizzesPassed'));
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update($validated);

        return redirect()->route('users.show', $user)->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        // SoftDeletes: sets deleted_at, bookings are preserved.
        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deactivated successfully.');
    }
}
