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
        Carbon::setLocale('fr');
        $request->validate([
            'date'        => 'nullable|date',
            'employee_id' => 'nullable|integer|exists:users,id',
            'month'       => 'nullable|date_format:Y-m',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date',
        ]);

        $date = Carbon::parse($request->query('date', today()->toDateString()))->toDateString();
        $employeeId = $request->query('employee_id');
        $month = $request->query('month', Carbon::parse($date)->format('Y-m'));

        // Date de fin (jour X)
        $endCarbon = $request->filled('end_date')
            ? Carbon::parse($request->query('end_date'))
            : Carbon::parse($date);

        // Date de début : start_date si fournie, sinon le 5 du mois (ou du mois précédent si jour < 5)
        if ($request->filled('start_date')) {
            $startCarbon = Carbon::parse($request->query('start_date'));
        } else {
            $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $defaultStart = $monthStart->copy()->day(5);
            if ($endCarbon->lt($defaultStart)) {
                $defaultStart = $endCarbon->copy()->subMonthNoOverflow()->day(5);
            }
            $startCarbon = $defaultStart;
        }

        if ($startCarbon->gt($endCarbon)) {
            $startCarbon = $endCarbon->copy();
        }

        $reportStart = $startCarbon->toDateString();
        $reportEnd   = $endCarbon->toDateString();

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

        // Rapport d'un employé de start_date (ex: 05/11) jusqu'à end_date (ex: 05/12), incluant les absences
        $selectedEmployee = null;
        $monthlyAttendances = collect();
        $reportRows = collect();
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
                    ->whereBetween('date', [$reportStart, $reportEnd])
                    ->orderByDesc('date')
                    ->get();

                $attendancesByDate = $monthlyAttendances->keyBy(
                    fn ($a) => $a->date?->toDateString() ?? (string) $a->date
                );

                // Liste jour par jour du plus récent au plus ancien (hors dimanche)
                $reportRows = collect(CarbonPeriod::create($startCarbon, $endCarbon))
                    ->filter(fn (Carbon $d) => ! $d->isSunday())
                    ->reverse()
                    ->map(function (Carbon $day) use ($attendancesByDate) {
                        return [
                            'date'       => $day->copy(),
                            'attendance' => $attendancesByDate->get($day->toDateString()),
                        ];
                    })
                    ->values();

                $daysPresent  = $monthlyAttendances->count();
                $daysLate     = $monthlyAttendances->where('status', 'late')->count();
                $daysOntime   = $monthlyAttendances->where('status', '!=', 'late')->count();
                $expectedDays = $reportRows->count();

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
            'reportStart'        => $reportStart,
            'reportEnd'          => $reportEnd,
            'employees'          => $employees,
            'rows'               => $rows,
            'stats'              => $stats,
            'setting'            => AttendanceSetting::current(),
            'selectedEmployee'   => $selectedEmployee,
            'monthlyAttendances' => $monthlyAttendances,
            'reportRows'         => $reportRows,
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

        return back()->with('status', 'Envoi des rapports exécuté avec succès.');
    }
}
