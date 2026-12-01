<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PresenceController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date'        => 'nullable|date',
            'employee_id' => 'nullable|integer|exists:users,id',
            'month'       => 'nullable|date_format:Y-m',
        ]);

        $date = Carbon::parse($request->query('date', today()->toDateString()))->toDateString();$employeeId = $request->query('employee_id');$month = $request->query('month', Carbon::parse($date)->format('Y-m'));

        $employees = User::where('role', 'employee')
            ->orderBy('name')
            ->orderBy('prenoms')
            ->get();

        $attendances = Attendance::whereDate('date',$date)->get()->keyBy('user_id');

        $stats = [
            'total'   => $employees->count(),
            'present' => $employees->filter(fn ($u) => $attendances->has($u->id))->count(),
            'late'    => $employees->filter(fn ($u) => $attendances->get($u->id)?->status === 'late')->count(),
        ];
        $stats['absent'] = $stats['total'] -$stats['present'];

        $rows =$employees
            ->when($employeeId, fn ($c) => $c->where('id', (int)$employeeId))
            ->map(fn ($u) => ['user' =>$u, 'attendance' => $attendances->get($u->id)])
            ->values();

        // Liste des présences sur le mois choisi pour un employé donné
        $selectedEmployee = null;
        $monthlyAttendances = collect();$monthlySummary = [
            'days_present' => 0,
            'days_late'    => 0,
            'days_ontime'  => 0,
        ];

        if ($employeeId) {$selectedEmployee = $employees->firstWhere('id', (int)$employeeId);

            if ($selectedEmployee) {
                $startOfMonth = Carbon::createFromFormat('Y-m',$month)->startOfMonth()->toDateString();
                $endOfMonth = Carbon::createFromFormat('Y-m',$month)->endOfMonth()->toDateString();

                $monthlyAttendances = Attendance::where('user_id',$selectedEmployee->id)
                    ->whereBetween('date', [$startOfMonth,$endOfMonth])
                    ->orderByDesc('date')
                    ->get();

                $monthlySummary['days_present'] =$monthlyAttendances->count();
                $monthlySummary['days_late'] =$monthlyAttendances->where('status', 'late')->count();
                $monthlySummary['days_ontime'] =$monthlyAttendances->where('status', '!=', 'late')->count();
            }
        }

        return view('admin.presence', [
            'date'               => $date,
            'isToday'            => $date === today()->toDateString(),
            'employeeId'         => $employeeId,
            'month'              => $month,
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
        $data =$request->validate([
            'late_time' => 'required|date_format:H:i',
        ]);

        AttendanceSetting::current()->update(['late_time' => $data['late_time'] . ':00']);

        return back()->with('status', "Heure limite d'arrivée enregistrée.");
    }
}
