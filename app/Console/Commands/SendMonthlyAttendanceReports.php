<?php

namespace App\Console\Commands;

use App\Mail\MonthlyAttendanceReportMail;
use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class SendMonthlyAttendanceReports extends Command
{
    protected $signature = 'attendance:send-monthly-reports {--date= : Date de fin (jour X) au format YYYY-MM-DD} {--user= : ID d\'un utilisateur spécifique pour test}';

    protected $description = 'Génère et envoie par e-mail le rapport de présence (du 5 au jour X) à chaque utilisateur';

    public function handle(): int
    {
        $endDateCarbon = $this->option('date')
            ? Carbon::parse($this->option('date'))
            : today();

        // Du 5 du mois de la date choisie jusqu'au jour X (ou du 5 du mois précédent si jour X < 5)
        $startDateCarbon = $endDateCarbon->copy()->day(5);
        if ($startDateCarbon->gt($endDateCarbon)) {
            $startDateCarbon = $endDateCarbon->copy()->subMonthNoOverflow()->day(5);
        }

        $startDate = $startDateCarbon->toDateString();
        $endDate = $endDateCarbon->toDateString();

        $query = User::whereNotNull('email')->where('email', '!=', '');
        if ($this->option('user')) {
            $query->where('id', (int) $this->option('user'));
        }

        $users = $query->get();

        if ($users->isEmpty()) {
            $this->warn('Aucun utilisateur avec adresse e-mail trouvé.');
            return self::SUCCESS;
        }

        // Jours ouvrés (hors dimanche) sur la période
        $workingDays = collect(CarbonPeriod::create($startDateCarbon, $endDateCarbon))
            ->filter(fn (Carbon $d) => ! $d->isSunday())
            ->values();

        $expectedDays = $workingDays->count();
        $sentCount = 0;

        foreach ($users as $user) {
            $attendances = Attendance::where('user_id', $user->id)
                ->whereBetween('date', [$startDate, $endDate])
                ->orderBy('date')
                ->get();

            $attendancesByDate = $attendances->keyBy(
                fn ($a) => $a->date?->toDateString() ?? (string) $a->date
            );

            $reportRows = $workingDays->map(function (Carbon $day) use ($attendancesByDate) {
                return [
                    'date'       => $day->copy(),
                    'attendance' => $attendancesByDate->get($day->toDateString()),
                ];
            });

            $daysPresent = $attendances->count();
            $daysLate = $attendances->where('status', 'late')->count();
            $daysOntime = $attendances->where('status', '!=', 'late')->count();
            $daysAbsentEstimate = max(0, $expectedDays - $daysPresent);

            $summary = [
                'days_present'         => $daysPresent,
                'days_ontime'          => $daysOntime,
                'days_late'            => $daysLate,
                'days_absent_estimate' => $daysAbsentEstimate,
            ];

            Mail::to($user->email)->send(
                new MonthlyAttendanceReportMail($user, $startDate, $endDate, $summary, $reportRows)
            );

            $sentCount++;
            $this->info("Rapport envoyé à {$user->email} ({$startDate} -> {$endDate}).");
        }

        $this->info("Terminé : {$sentCount} rapport(s) envoyé(s).");
        return self::SUCCESS;
    }
}
