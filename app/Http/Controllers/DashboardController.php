<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Package;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user()->load('package', 'wallet');

        if ($user->role === 'admin') {
            $totalUsers = User::count();
            $totalAdmins = User::where('role', 'admin')->count();
            $totalMembers = $totalUsers - $totalAdmins;

            $devicesRegistered = Device::whereNotNull('user_id')->count();
            $devicesAnonymous = Device::whereNull('user_id')->count();
            $totalDevices = $devicesRegistered + $devicesAnonymous;

            $now = now();
            $runningAccounts = User::whereNotNull('package_id')
                ->where(function ($query) use ($now) {
                    $query
                        ->whereNull('package_expires_at')
                        ->orWhere('package_expires_at', '>=', $now);
                })
                ->count();
            $expiredAccounts = User::whereNotNull('package_id')
                ->whereNotNull('package_expires_at')
                ->where('package_expires_at', '<', $now)
                ->count();

            $packageStats = Package::query()
                ->withCount('users')
                ->orderBy('price')
                ->get();

            // Initial chart: last 30 days
            ['labels' => $growthLabels, 'data' => $growthData] = $this->buildGrowthData('30days');

            return view('dashboard.index', compact(
                'totalUsers',
                'totalAdmins',
                'totalMembers',
                'totalDevices',
                'devicesRegistered',
                'devicesAnonymous',
                'runningAccounts',
                'expiredAccounts',
                'packageStats',
                'growthLabels',
                'growthData'
            ));
        }

        return view('dashboard.index', [
            'plan' => $user->package,
            'expiresAt' => $user->package_expires_at,
            'wallet' => $user->wallet,
        ]);
    }

    /**
     * AJAX endpoint: return chart data for device growth.
     * Query params:
     *   mode = 30days | this_month | this_year | month_year | range
     *   year  = 2025   (for this_year / month_year)
     *   month = 1–12   (for month_year)
     *   from  = Y-m-d  (for range)
     *   to    = Y-m-d  (for range)
     */
    public function deviceGrowth(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $mode = $request->query('mode', '30days');

        ['labels' => $labels, 'data' => $data, 'title' => $title] = $this->buildGrowthData($mode, $request);

        return response()->json(compact('labels', 'data', 'title'));
    }

    private function buildGrowthData(string $mode, ?Request $request = null): array
    {
        $labels = [];
        $data   = [];
        $title  = '';

        switch ($mode) {
            // ── Last 30 days (default) ────────────────────────────────────
            case '30days':
            default:
                $title = '30 Hari Terakhir';
                $rows = $this->queryByDay(now()->subDays(29)->startOfDay(), now()->endOfDay());
                for ($i = 29; $i >= 0; $i--) {
                    $date = now()->subDays($i)->format('Y-m-d');
                    $labels[] = now()->subDays($i)->format('d M');
                    $data[]   = (int) ($rows->get($date, 0));
                }
                break;

            // ── This month — per day ──────────────────────────────────────
            case 'this_month':
                $start = now()->startOfMonth();
                $end   = now()->endOfMonth();
                $title = 'Bulan Ini (' . $start->isoFormat('MMMM YYYY') . ')';
                $rows  = $this->queryByDay($start, $end);
                $days  = (int) $start->daysInMonth;
                for ($d = 1; $d <= $days; $d++) {
                    $date   = $start->copy()->day($d)->format('Y-m-d');
                    $labels[] = $start->copy()->day($d)->format('d M');
                    $data[]   = (int) ($rows->get($date, 0));
                }
                break;

            // ── This year — per month ─────────────────────────────────────
            case 'this_year':
                $year  = (int) ($request?->query('year') ?: now()->year);
                $title = "Tahun $year";
                $rows  = $this->queryByMonth(
                    Carbon::create($year, 1, 1)->startOfDay(),
                    Carbon::create($year, 12, 31)->endOfDay()
                );
                for ($m = 1; $m <= 12; $m++) {
                    $key    = Carbon::create($year, $m, 1)->format('Y-m');
                    $labels[] = Carbon::create($year, $m, 1)->isoFormat('MMM');
                    $data[]   = (int) ($rows->get($key, 0));
                }
                break;

            // ── Specific month/year — per day ─────────────────────────────
            case 'month_year':
                $year  = (int) ($request?->query('year') ?: now()->year);
                $month = (int) ($request?->query('month') ?: now()->month);
                $start = Carbon::create($year, $month, 1)->startOfDay();
                $end   = $start->copy()->endOfMonth();
                $title = $start->isoFormat('MMMM YYYY');
                $rows  = $this->queryByDay($start, $end);
                $days  = (int) $start->daysInMonth;
                for ($d = 1; $d <= $days; $d++) {
                    $date   = $start->copy()->day($d)->format('Y-m-d');
                    $labels[] = $start->copy()->day($d)->format('d');
                    $data[]   = (int) ($rows->get($date, 0));
                }
                break;

            // ── Custom date range — per day or per month ──────────────────
            case 'range':
                $from = Carbon::parse($request?->query('from') ?: now()->subDays(29))->startOfDay();
                $to   = Carbon::parse($request?->query('to') ?: now())->endOfDay();
                // Clamp to sensible range
                if ($from->gt($to)) [$from, $to] = [$to, $from];
                $diffDays = $from->diffInDays($to);
                $title = $from->format('d M Y') . ' – ' . $to->format('d M Y');

                if ($diffDays <= 90) {
                    // Per day
                    $rows = $this->queryByDay($from, $to);
                    for ($i = 0; $i <= $diffDays; $i++) {
                        $date   = $from->copy()->addDays($i)->format('Y-m-d');
                        $labels[] = $from->copy()->addDays($i)->format('d M');
                        $data[]   = (int) ($rows->get($date, 0));
                    }
                } else {
                    // Per month
                    $rows   = $this->queryByMonth($from, $to);
                    $cursor = $from->copy()->startOfMonth();
                    while ($cursor->lte($to)) {
                        $key    = $cursor->format('Y-m');
                        $labels[] = $cursor->isoFormat('MMM YY');
                        $data[]   = (int) ($rows->get($key, 0));
                        $cursor->addMonth();
                    }
                }
                break;
        }

        return compact('labels', 'data', 'title');
    }

    private function queryByDay(Carbon $from, Carbon $to): \Illuminate\Support\Collection
    {
        return Device::query()
            ->selectRaw('DATE(created_at) as period, COUNT(*) as total')
            ->whereBetween('created_at', [$from, $to])
            ->groupByRaw('DATE(created_at)')
            ->orderBy('period')
            ->pluck('total', 'period');
    }

    private function queryByMonth(Carbon $from, Carbon $to): \Illuminate\Support\Collection
    {
        return Device::query()
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as period, COUNT(*) as total")
            ->whereBetween('created_at', [$from, $to])
            ->groupByRaw("DATE_FORMAT(created_at, '%Y-%m')")
            ->orderBy('period')
            ->pluck('total', 'period');
    }
}
