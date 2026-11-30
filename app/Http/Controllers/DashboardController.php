<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\ConsultationBooking;
use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\Payments;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const PAID_STATUSES = ['paid', 'succeeded'];

    public function index()
    {
        $year = (int) date('Y');

        // ---- Headline numbers ----
        $totalUsers = User::count();
        $totalCourses = Course::count();
        $activeCourses = Course::where('status', true)->count();
        $totalBookings = CourseBooking::count();
        $totalRevenue = Payments::whereIn('status', self::PAID_STATUSES)->sum('amount');

        $newUsersThisMonth = User::where('created_at', '>=', now()->startOfMonth())->count();

        $bookingsThisMonth = CourseBooking::where('created_at', '>=', now()->startOfMonth())->count();
        $bookingsLastMonth = CourseBooking::whereBetween('created_at', [
            now()->subMonthNoOverflow()->startOfMonth(),
            now()->subMonthNoOverflow()->endOfMonth(),
        ])->count();
        $bookingGrowth = $bookingsLastMonth > 0
            ? round((($bookingsThisMonth - $bookingsLastMonth) / $bookingsLastMonth) * 100, 1)
            : null;

        // ---- Booking status breakdown ----
        $paymentBreakdown = CourseBooking::select('payment_status', DB::raw('COUNT(*) as total'))
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status');

        $statusCounts = [
            'paid' => (int) ($paymentBreakdown['paid'] ?? 0),
            'pending' => (int) ($paymentBreakdown['pending'] ?? 0),
            'cancelled' => (int) ($paymentBreakdown['cancelled'] ?? 0),
        ];

        // ---- Monthly chart data (current year) ----
        $bookingsByMonth = CourseBooking::select(DB::raw('MONTH(created_at) as month'), DB::raw('COUNT(id) as total'))
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->pluck('total', 'month');

        $revenueByMonth = Payments::select(DB::raw('MONTH(created_at) as month'), DB::raw('SUM(amount) as total'))
            ->whereIn('status', self::PAID_STATUSES)
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->pluck('total', 'month');

        $chartLabels = [];
        $chartData = [];
        $revenueData = [];
        for ($m = 1; $m <= 12; $m++) {
            $chartLabels[] = date('M', mktime(0, 0, 0, $m, 1));
            $chartData[] = (int) ($bookingsByMonth[$m] ?? 0);
            $revenueData[] = round((float) ($revenueByMonth[$m] ?? 0), 2);
        }

        // ---- Consultations / referrals / community (app ke naye modules) ----
        $upcomingConsultations = ConsultationBooking::upcoming()->count();
        $consultationRevenue = (float) ConsultationBooking::where('payment_status', 'paid')->sum('amount');
        // Referral wallets mein jo paisa abhi payout nahi hua
        $pendingPayouts = (float) User::where('wallet_balance', '>', 0)->sum('wallet_balance');
        $pendingPayoutsCount = User::where('wallet_balance', '>', 0)->count();
        $openReports = Report::where('status', 'pending')->count();
        $communitiesCount = Community::count();

        $nextConsultations = ConsultationBooking::upcoming()
            ->with(['user', 'consultant'])
            ->orderBy('starts_at')
            ->take(5)
            ->get();

        // ---- Lists ----
        $recentBookings = CourseBooking::with(['user', 'course'])->latest()->take(6)->get();

        $recentPayments = Payments::with('user')->latest()->take(5)->get();

        $topCourses = Course::withCount('bookings')
            ->with('category')
            ->orderByDesc('bookings_count')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalUsers',
            'totalCourses',
            'activeCourses',
            'totalBookings',
            'totalRevenue',
            'newUsersThisMonth',
            'bookingsThisMonth',
            'bookingGrowth',
            'statusCounts',
            'chartLabels',
            'chartData',
            'revenueData',
            'recentBookings',
            'recentPayments',
            'topCourses',
            'year',
            'upcomingConsultations',
            'consultationRevenue',
            'pendingPayouts',
            'pendingPayoutsCount',
            'openReports',
            'communitiesCount',
            'nextConsultations'
        ));
    }
}
