<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Plan;
use App\Models\PlanSubscribe;
use App\Models\User;
use App\Support\SqlDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:dashboard-read')->only('index');
    }

    public function index()
    {
        $businesses = Business::with('enrolled_plan:id,plan_id', 'enrolled_plan.plan:id,subscriptionName', 'category:id,name')->latest()->take(5)->get();

        return view('admin.dashboard.index', compact('businesses'));
    }

    public function getDashboardData()
    {
        $data['total_businesses'] = Business::count();
        $data['expired_businesses'] = Business::where('will_expire', '<', now())->count();
        $data['plan_subscribes'] = PlanSubscribe::count();
        $data['business_categories'] = BusinessCategory::count();
        $data['total_plans'] = Plan::count();
        $data['total_staffs'] = User::whereNotIn('role', ['superadmin', 'staff', 'shop-owner'])->count();

        return response()->json($data);
    }

    public function subscriptionPlan(Request $request)
    {
        $year = $request->input('year', date('Y'));

        $subscription = PlanSubscribe::with('plan:id,subscriptionName')
            ->select('plan_id', DB::raw('COUNT(*) as plan_count'))
            ->whereYear('created_at', $year)
            ->groupBy('plan_id')
            ->orderByDesc('plan_count')
            ->limit(4)
            ->get();

        return response()->json($subscription);
    }

    public function yearlySubscriptions(Request $request)
    {
        $year = $request->input('year', date('Y'));

        // MONTHNAME() is MySQL-only: PostgreSQL has to_char() and sqlite has no
        // month names at all. Group the month number in SQL, resolve the name in
        // PHP, and the payload keeps its {month, total_amount} shape.
        $month = SqlDate::month('created_at');

        $subscriptions = PlanSubscribe::whereYear('created_at', $year)
            ->selectRaw($month.' as month_number, SUM(price) as total_amount')
            ->groupByRaw($month)
            ->orderByRaw($month)
            ->get()
            ->map(fn ($row) => [
                // The chart axis is the most visible piece of text on an Arabic
                // dashboard, and "Jan … Dec" in an RTL screen is the tell that
                // the panel was translated rather than written for Arabic.
                'month' => $this->monthLabel((int) $row->month_number),
                'total_amount' => $row->total_amount,
            ]);

        return response()->json($subscriptions);
    }

    /** Arabic month names for the finance chart, in order. */
    private const ARABIC_MONTHS = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
        7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
    ];

    private function monthLabel(int $month): string
    {
        if (app()->getLocale() === 'ar') {
            return self::ARABIC_MONTHS[$month] ?? SqlDate::monthName($month);
        }

        return SqlDate::monthName($month);
    }
}
