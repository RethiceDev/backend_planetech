<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Planetech Administration - Présences</title>

    {{-- Tailwind --}}
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: {
                            50: '#f2f7f4',
                            700: '#1b4d3e',
                            900: '#0f2c23',
                        },
                        signal: '#1b4d3e',
                        ink: '#111827',
                        'slate-muted': '#6b7280'
                    }
                }
            }
        }
    </script>

    {{-- Lucide --}}
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-gray-50 font-sans text-slate-800 antialiased">

    @php
        $methods = [
            'qr'           => 'QR code',
            'qr_direct'    => 'QR code',
            'pin_borne'    => 'PIN (borne)',
            'qr_biometrie' => 'QR code',
            'qr_pin'       => 'QR code',
        ];
        $currentReportStart = $reportStart ?? '2026-11-05';
        $currentReportEnd   = $reportEnd ?? '2026-12-05';
        $activeEmployeeId   = $selectedEmployee->id ?? $employeeId;
        $rowsForReport      = $reportRows ?? collect();
    @endphp

    <div class="flex h-screen overflow-hidden">

        {{-- SIDEBAR --}}
        @include('admin.aside')

        {{-- CONTENU PRINCIPAL --}}
        <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">

            <main class="p-6 lg:p-8 space-y-6">

                {{-- MESSAGES --}}
                @if (session('status') || session('success'))
                    <div class="px-4 py-3 rounded-xl bg-green-100 border border-green-300 text-green-700 font-medium text-sm flex items-center gap-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                        <span>{{ session('status') ?? session('success') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- EN-TÊTE --}}
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                            <i data-lucide="calendar-check" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-slate-900">Présences</h1>
                            <p class="text-sm text-slate-muted mt-0.5 capitalize">
                                {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l d F Y') }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                onclick="document.getElementById('reportModal').classList.remove('hidden')"
                                class="px-4 py-2.5 rounded-xl bg-white border border-gray-200 hover:bg-gray-50 text-slate-800 text-sm font-medium transition flex items-center gap-2 shadow-sm">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4 text-forest-700"></i>
                            Rapport employé (5 → jour X)
                        </button>

                        <a href="https://presence.planetechsarl.com/"
                           class="px-4 py-2.5 rounded-xl bg-forest-700 hover:bg-forest-900 text-white text-sm font-medium transition flex items-center gap-2 shadow-sm">
                            <i data-lucide="qr-code" class="w-4 h-4"></i>
                            Ouvrir la borne
                        </a>
                    </div>
                </div>

                {{-- CARTES STATISTIQUES --}}
                <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="bg-forest-900 text-white rounded-2xl p-5 shadow-sm flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-emerald-100">Employés</span>
                            <div class="h-8 w-8 rounded-lg bg-white/10 flex items-center justify-center">
                                <i data-lucide="users" class="w-4 h-4 text-emerald-200"></i>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="text-3xl font-bold">{{ $stats['total'] }}</p>
                            <p class="text-xs text-emerald-200 mt-1">Effectif enregistré</p>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-muted">Présents</span>
                            <div class="h-8 w-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center">
                                <i data-lucide="user-check" class="w-4 h-4"></i>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="text-3xl font-bold text-emerald-700">{{ $stats['present'] }}</p>
                            <p class="text-xs text-slate-muted mt-1">Pointés ce jour</p>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-muted">Retard</span>
                            <div class="h-8 w-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                                <i data-lucide="clock" class="w-4 h-4"></i>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="text-3xl font-bold text-amber-600">{{ $stats['late'] }}</p>
                            <p class="text-xs text-slate-muted mt-1">Après {{ substr($setting->late_time, 0, 5) }}</p>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-muted">Absents</span>
                            <div class="h-8 w-8 rounded-lg bg-red-50 text-red-600 flex items-center justify-center">
                                <i data-lucide="user-x" class="w-4 h-4"></i>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="text-3xl font-bold text-red-600">{{ $stats['absent'] }}</p>
                            <p class="text-xs text-slate-muted mt-1">Non pointés</p>
                        </div>
                    </div>
                </section>

                {{-- ZONE DE FILTRES CLAIRE ET INTUITIVE --}}
                <section class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                        <div class="flex items-center gap-2">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4 text-forest-700"></i>
                            <h2 class="text-sm font-bold text-slate-900">Filtrer les présences</h2>
                        </div>
                        <p class="text-xs text-slate-muted">
                            Sélectionnez un employé et une plage (ex. du 05/11/2026 au 05/12/2026).
                        </p>
                    </div>

                    <form id="filterForm" method="GET" action="{{ route('presence.index') }}"
                          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">

                        {{-- 1. Employé --}}
                        <div class="lg:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="f-emp">
                                1. Employé
                            </label>
                            <select id="f-emp" name="employee_id" onchange="this.form.submit()"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm text-slate-700 focus:outline-none focus:border-forest-700 bg-white">
                                <option value="">Tous les employés</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected((string) $activeEmployeeId === (string) $employee->id)>
                                        {{ trim(($employee->name ?? '') . ' ' . ($employee->prenoms ?? '')) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- 2. Date du jour --}}
                        <div class="lg:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="f-date">
                                2. Date (feuille)
                            </label>
                            <input id="f-date" type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm text-slate-700 focus:outline-none focus:border-forest-700 bg-white">
                        </div>

                        {{-- 3. Date de début --}}
                        <div class="lg:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="f-start-date">
                                3. Du (début)
                            </label>
                            <input id="f-start-date" type="date" name="start_date" value="{{ $currentReportStart }}" onchange="this.form.submit()"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm text-slate-700 focus:outline-none focus:border-forest-700 bg-white">
                        </div>

                        {{-- 4. Date de fin (jour X) --}}
                        <div class="lg:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="f-end-date">
                                4. Au (jour X)
                            </label>
                            <input id="f-end-date" type="date" name="end_date" value="{{ $currentReportEnd }}" onchange="this.form.submit()"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm text-slate-700 focus:outline-none focus:border-forest-700 bg-white">
                        </div>

                        {{-- Boutons d'action --}}
                        <div class="lg:col-span-2 flex items-center gap-2">
                            <button type="submit"
                                    class="flex-1 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium transition shadow-sm flex items-center justify-center gap-1.5">
                                <i data-lucide="search" class="w-4 h-4"></i>
                                Afficher
                            </button>

                            @if ($activeEmployeeId || $date !== today()->toDateString() || request()->hasAny(['start_date', 'end_date']))
                                <a href="{{ route('presence.index') }}" title="Réinitialiser les filtres"
                                   class="px-3 py-2.5 rounded-xl border border-gray-200 text-slate-600 hover:bg-gray-50 text-sm font-medium transition flex items-center justify-center">
                                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                </a>
                            @endif
                        </div>

                    </form>
                </section>

                {{-- TABLEAU DES PRÉSENCES DU JOUR --}}
                <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-bold text-slate-900 text-base">Feuille de présence du jour</h2>
                            <p class="text-xs text-slate-muted mt-0.5 capitalize">
                                Journée du {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('d F Y') }}
                            </p>
                        </div>
                        @if ($isToday)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-medium">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                Actualisation auto (30s)
                            </span>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-muted">
                                <tr>
                                    <th class="px-6 py-3.5">Employé</th>
                                    <th class="px-6 py-3.5">Matricule</th>
                                    <th class="px-6 py-3.5">Poste</th>
                                    <th class="px-6 py-3.5">Statut</th>
                                    <th class="px-6 py-3.5">Arrivée</th>
                                    <th class="px-6 py-3.5">Départ</th>
                                    <th class="px-6 py-3.5">Méthode</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($rows as $row)
                                    @php
                                        $a = $row['attendance'];
                                        $fullName = trim(($row['user']->name ?? '') . ' ' . ($row['user']->prenoms ?? ''));
                                    @endphp
                                    <tr class="hover:bg-gray-50/70 transition">
                                        <td class="px-6 py-3.5 font-semibold text-slate-900">{{ $fullName }}</td>
                                        <td class="px-6 py-3.5 font-mono text-xs text-slate-600">{{ $row['user']->matricule ?? '—' }}</td>
                                        <td class="px-6 py-3.5 text-slate-700">{{ $row['user']->poste ?? '—' }}</td>
                                        <td class="px-6 py-3.5">
                                            @if (! $a)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-semibold">
                                                    Absent
                                                </span>
                                            @elseif ($a->status === 'late')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 text-xs font-semibold">
                                                    En retard
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-green-100 text-green-700 text-xs font-semibold">
                                                    À l'heure
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-3.5 tabular-nums text-slate-700">{{ $a?->check_in_at?->format('H:i') ?? '—' }}</td>
                                        <td class="px-6 py-3.5 tabular-nums text-slate-700">{{ $a?->check_out_at?->format('H:i') ?? '—' }}</td>
                                        <td class="px-6 py-3.5 text-slate-600">
                                            @if ($a)
                                                {{ $methods[$a->check_in_method] ?? $a->check_in_method }}
                                                @if ($a->check_out_method && ($methods[$a->check_out_method] ?? $a->check_out_method) !== ($methods[$a->check_in_method] ?? $a->check_in_method))
                                                    <span class="text-slate-400">/ {{ $methods[$a->check_out_method] ?? $a->check_out_method }}</span>
                                                @endif
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-10 text-center text-slate-muted">
                                            Aucun employé enregistré.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- RAPPORT EMPLOYÉ : DU 5 NOVEMBRE AU 5 DÉCEMBRE (INCLUANT LES ABSENCES) --}}
                @if ($selectedEmployee)
                    @php
                        $selectedName = trim(($selectedEmployee->name ?? '') . ' ' . ($selectedEmployee->prenoms ?? ''));
                        $startFormatted = \Illuminate\Support\Carbon::parse($currentReportStart)->format('d/m/Y');
                        $endFormatted   = \Illuminate\Support\Carbon::parse($currentReportEnd)->format('d/m/Y');
                    @endphp
                    <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="font-bold text-slate-900 text-base">
                                    Rapport : {{ $selectedName }} — du {{ $startFormatted }} au {{ $endFormatted }}
                                </h2>
                                <p class="text-xs text-slate-muted mt-0.5">
                                    {{ $monthlySummary['days_present'] }} jour(s) pointé(s)
                                    · {{ $monthlySummary['days_ontime'] }} à l'heure
                                    · {{ $monthlySummary['days_late'] }} en retard
                                    @if (isset($monthlySummary['days_absent_estimate']))
                                        · {{ $monthlySummary['days_absent_estimate'] }} absence(s)
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-muted">
                                    <tr>
                                        <th class="px-6 py-3.5">Date</th>
                                        <th class="px-6 py-3.5">Statut</th>
                                        <th class="px-6 py-3.5">Arrivée</th>
                                        <th class="px-6 py-3.5">Départ</th>
                                        <th class="px-6 py-3.5">Poste</th>
                                        <th class="px-6 py-3.5">Méthode</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($rowsForReport as $r)
                                        @php
                                            $item = $r['attendance'];
                                            $dayCarbon = $r['date'];
                                        @endphp
                                        <tr class="hover:bg-gray-50/70 transition">
                                            <td class="px-6 py-3.5 font-medium text-slate-900 capitalize">
                                                {{ $dayCarbon->translatedFormat('l d/m/Y') }}
                                            </td>
                                            <td class="px-6 py-3.5">
                                                @if (! $item)
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-semibold">
                                                        Absent
                                                    </span>
                                                @elseif ($item->status === 'late')
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 text-xs font-semibold">
                                                        En retard
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-green-100 text-green-700 text-xs font-semibold">
                                                        À l'heure
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-3.5 tabular-nums text-slate-700">{{ $item?->check_in_at?->format('H:i') ?? '—' }}</td>
                                            <td class="px-6 py-3.5 tabular-nums text-slate-700">{{ $item?->check_out_at?->format('H:i') ?? '—' }}</td>
                                            <td class="px-6 py-3.5 text-slate-700">{{ $item?->user?->poste ?? $selectedEmployee->poste ?? '—' }}</td>
                                            <td class="px-6 py-3.5 text-slate-600">
                                                @if ($item)
                                                    {{ $methods[$item->check_in_method] ?? $item->check_in_method }}
                                                    @if ($item->check_out_method && ($methods[$item->check_out_method] ?? $item->check_out_method) !== ($methods[$item->check_in_method] ?? $item->check_in_method))
                                                        <span class="text-slate-400">/ {{ $methods[$item->check_out_method] ?? $item->check_out_method }}</span>
                                                    @endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-6 py-10 text-center text-slate-muted">
                                                Aucun jour ouvré sur cette période.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif

                {{-- PARAMÉTRAGE DE L'HEURE LIMITE (EN BAS DE PAGE) --}}
                <section class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-xl bg-forest-50 text-forest-700 flex items-center justify-center shrink-0">
                                <i data-lucide="settings" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Paramètres de pointage</h2>
                                <p class="text-xs text-slate-muted mt-0.5">
                                    Tout pointage effectué après cette heure est automatiquement marqué « En retard ».
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('presence.settings') }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1" for="s-late">
                                    Heure limite d'arrivée
                                </label>
                                <input id="s-late" name="late_time" type="time" required
                                       value="{{ old('late_time', substr($setting->late_time, 0, 5)) }}"
                                       class="px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm text-slate-700 focus:outline-none focus:border-forest-700 bg-white">
                            </div>
                            <button type="submit"
                                    class="px-5 py-2.5 rounded-xl bg-forest-700 hover:bg-forest-900 text-white text-sm font-medium transition shadow-sm flex items-center gap-2">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                Enregistrer
                            </button>
                        </form>
                    </div>
                </section>

            </main>

        </div>

    </div>

    {{-- MODAL RAPPORT EMPLOYÉ (DU 5 AU JOUR X) + ENVOI MAIL --}}
    <div id="reportModal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 class="text-base font-bold text-slate-900">Rapport individuel (du 5 au jour X)</h3>
                <button type="button" onclick="document.getElementById('reportModal').classList.add('hidden')"
                        class="text-slate-400 hover:text-slate-700">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="GET" action="{{ route('presence.index') }}" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Employé</label>
                    <select name="employee_id" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white">
                        <option value="">-- Choisir un employé --</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((string) $activeEmployeeId === (string) $employee->id)>
                                {{ trim(($employee->name ?? '') . ' ' . ($employee->prenoms ?? '')) }}
                                @if($employee->poste) ({{ $employee->poste }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Date de début</label>
                        <input type="date" name="start_date" value="{{ $currentReportStart }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Date de fin (jour X)</label>
                        <input type="date" name="end_date" value="{{ $currentReportEnd }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-sm bg-white">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('reportModal').classList.add('hidden')"
                            class="px-4 py-2 rounded-xl border border-gray-200 text-sm text-slate-600">
                        Annuler
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-forest-700 hover:bg-forest-900 text-white text-sm font-medium">
                        Afficher le rapport
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('presence.reports.send') }}" class="border-t border-gray-100 pt-4 flex items-center justify-between gap-3">
                @csrf
                <input type="hidden" name="end_date" value="{{ $currentReportEnd }}">
                @if ($activeEmployeeId)
                    <input type="hidden" name="user_id" value="{{ $activeEmployeeId }}">
                @endif
                <span class="text-xs text-slate-muted">Envoi automatique chaque <strong>5 du mois</strong> à 08:00.</span>
                <button type="submit"
                        class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium shrink-0">
                    Envoyer par mail maintenant
                </button>
            </form>
        </div>
    </div>

    <script>
        if (window.lucide) {
            lucide.createIcons();
        }
    </script>

    @if ($isToday)
    <script>
        setInterval(function () {
            const active = document.activeElement;
            const typing = active && ['INPUT', 'SELECT', 'TEXTAREA'].includes(active.tagName);
            if (!typing) window.location.reload();
        }, 30000);
    </script>
    @endif

</body>
</html>
