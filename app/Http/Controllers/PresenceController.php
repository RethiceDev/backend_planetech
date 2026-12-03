<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;

class PresenceController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date'        => 'nullable|date',
            'employee_id' => 'nullable|integer|exists:users,id',
            'month'       => 'nullable|date_format:Y-m',
            'end_date'    => 'nullable|date',
        ]);

        $date = Carbon::parse($request->query('date', today()->toDateString()))->toDateString();
        $employeeId = $request->query('employee_id');
        $month = $request->query('month', Carbon::parse($date)->format('Y-m'));

        // Jour X : date de fin choisie (par défaut la date courante / aujourd'hui dans le mois choisi)
        $defaultEnd = $request->query('end_date')
            ? Carbon::parse($request->query('end_date'))
            : Carbon::parse($date);

        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $reportStart = $monthStart->copy()->day(5);

        // Si la date de fin est antérieure au 5, on borne au 5 pour garder une plage cohérente
        $reportEnd = $defaultEnd->copy();
        if ($reportEnd->format('Y-m') !== $month) {
            $reportEnd = $monthStart->copy()->endOfMonth()->min(today());
        }
        if ($reportEnd->lt($reportStart)) {
            $reportEnd = $reportStart->copy();
        }

        $employees = User::where('role', 'employee')
            ->orderBy('name')
            ->orderBy('prenoms')
            ->get();

        $attendances = Attendance::whereDate('date', $date)->get()->keyBy('user_id');

        $stats = [
            'total'   => $employees->count(),
            'present' => $employees->filter(fn ($u) => $attendances->has($u->id))->count(),
            'late'    => $employees->filter(fn ($u) => $attendances->get($u->id)?->status === 'late')->count(),
        ];
        $stats['absent'] = $stats['total'] - $stats['present'];

        $rows = $employees
            ->when($employeeId, fn ($c) => $c->where('id', (int) $employeeId))
            ->map(fn ($u) => ['user' => $u, 'attendance' => $attendances->get($u->id)])
            ->values();

        // Rapport d'un employé du 5 du mois jusqu'au jour X
        $selectedEmployee = null;
        $monthlyAttendances = collect();
        $monthlySummary = [
            'days_present'         => 0,
            'days_late'            => 0,
            'days_ontime'          => 0,
            'days_absent_estimate' => 0,
            'expected_days'        => 0,
        ];

        if ($employeeId) {
            $selectedEmployee = $employees->firstWhere('id', (int) $employeeId);

            if ($selectedEmployee) {
                $monthlyAttendances = Attendance::where('user_id', $selectedEmployee->id)
                    ->whereBetween('date', [$reportStart->toDateString(), $reportEnd->toDateString()])
                    ->orderByDesc('date')
                    ->get();

                $expectedDays = collect(CarbonPeriod::create($reportStart, $reportEnd))
                    ->filter(fn (Carbon $d) => ! $d->isSunday())
                    ->count();

                $daysPresent = $monthlyAttendances->count();
                $daysLate = $monthlyAttendances->where('status', 'late')->count();
                $daysOntime = $monthlyAttendances->where('status', '!=', 'late')->count();

                $monthlySummary = [
                    'days_present'         => $daysPresent,
                    'days_late'            => $daysLate,
                    'days_ontime'          => $daysOntime,
                    'expected_days'        => $expectedDays,
                    'days_absent_estimate' => max(0, $expectedDays - $daysPresent),
                ];
            }
        }

        return view('admin.presence', [
            'date'               => $date,
            'isToday'            => $date === today()->toDateString(),
            'employeeId'         => $employeeId,
            'month'              => $month,
            'reportStart'        => $reportStart->toDateString(),
            'reportEnd'          => $reportEnd->toDateString(),
            'employees'          => $employees,
            'rows'               => $rows,
            'stats'              => $stats,
            'setting'            => AttendanceSetting::current(),
            'selectedEmployee'   => $selectedEmployee,
            'monthlyAttendances' => $monthlyAttendances,
            'monthlySummary'     => $monthlySummary,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'late_time' => 'required|date_format:H:i',
        ]);

        AttendanceSetting::current()->update(['late_time' => $data['late_time'] . ':00']);

        return back()->with('status', "Heure limite d'arrivée enregistrée.");
    }

    public function sendMonthlyReportsNow(Request $request)
    {
        $data = $request->validate([
            'end_date' => 'nullable|date',
            'user_id'  => 'nullable|integer|exists:users,id',
        ]);

        $params = [];
        if (! empty($data['end_date'])) {
            $params['--date'] = $data['end_date'];
        }
        if (! empty($data['user_id'])) {
            $params['--user'] = $data['user_id'];
        }

        Artisan::call('attendance:send-monthly-reports', $params);

        return back()->with('status', 'Envoi des rapports (du 5 au jour X) exécuté avec succès.');
    }
}
