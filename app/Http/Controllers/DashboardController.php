<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\Payments;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $totalUsers = User::count();
        $totalCourses = Course::count();
        $totalBookings = CourseBooking::count();
        
        
        $totalRevenue = Payments::where('status', 'paid')->orWhere('status', 'succeeded')->sum('amount');


        $recentBookings = CourseBooking::with(['user', 'course'])
            ->latest()
            ->take(5)
            ->get();

        $bookingsData = CourseBooking::select(
            DB::raw('COUNT(id) as count'), 
            DB::raw('MONTH(created_at) as month')
        )
        ->whereYear('created_at', date('Y'))
        ->groupBy('month')
        ->pluck('count', 'month');

        $chartLabels = [];
        $chartData = [];

        for ($i = 1; $i <= 12; $i++) {
            $monthName = date('F', mktime(0, 0, 0, $i, 1));
            $chartLabels[] = $monthName;
            $chartData[] = $bookingsData[$i] ?? 0;
        }

        return view('dashboard', compact(
            'totalUsers', 
            'totalCourses', 
            'totalBookings', 
            'totalRevenue', 
            'recentBookings',
            'chartLabels',
            'chartData'
        ));
    }
}
