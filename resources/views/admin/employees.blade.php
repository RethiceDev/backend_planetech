<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employés</title>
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
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50 font-sans text-slate-800 antialiased">

<div class="flex h-screen overflow-hidden">

    @includeIf('admin.aside')

    <div class="flex min-w-0 flex-1 flex-col overflow-y-auto">

        <main class="space-y-6 p-6 lg:p-8">
            @if(session('success'))
                <div class="p-3 rounded-xl bg-green-100 text-green-800 text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-3 rounded-xl bg-red-100 text-red-800 text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <h1 class="text-2xl font-bold">Gestion des employés</h1>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                {{-- Formulaire --}}
                <form
                    action="{{ isset($employee) ? route('employees.update', $employee->id) : route('employees.store') }}"
                    method="POST"
                    class="bg-white p-5 rounded-2xl border border-gray-200 space-y-4">
                    @csrf
                    @if(isset($employee))
                        @method('PUT')
                    @endif

                    <h2 class="font-bold text-base">
                        {{ isset($employee) ? 'Modifier l\'employé' : 'Ajouter un employé' }}
                    </h2>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Nom *</label>
                        <input type="text" name="name" value="{{ old('name', $employee->name ?? '') }}" required
                               placeholder="Ex. DOSSOU"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Prénoms *</label>
                        <input type="text" name="prenoms" value="{{ old('prenoms', $employee->prenoms ?? '') }}" required
                               placeholder="Ex. Jean Marc"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Email *</label>
                        <input type="email" name="email" value="{{ old('email', $employee->email ?? '') }}" required
                               placeholder="jean@entreprise.com"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Poste *</label>
                        <input type="text" name="poste" value="{{ old('poste', $employee->poste ?? '') }}" required
                               placeholder="Ex. Développeur web, Comptable..."
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
                    </div>

                    @if(isset($employee) && $employee->matricule)
                        <div>
                            <label class="block text-xs font-semibold mb-1 text-slate-500">Matricule (généré automatiquement)</label>
                            <input type="text" value="{{ $employee->matricule }}" readonly
                                   class="w-full px-3 py-2 rounded-xl border border-gray-200 bg-gray-50 text-slate-600 font-mono text-sm">
                        </div>
                    @else
                        <p class="text-xs text-slate-500 bg-gray-50 px-3 py-2 rounded-xl border border-gray-100">
                            Le matricule sera généré automatiquement par le système (ex. EMP001).
                        </p>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold mb-1">
                            Mot de passe {{ isset($employee) ? '(laisser vide pour garder)' : '(défaut : Employe#2026)' }}
                        </label>
                        <input type="password" name="password" placeholder="Employe#2026"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
                    </div>

                    <div class="flex gap-2">
                        @if(isset($employee))
                            <a href="{{ route('employees.index') }}"
                               class="px-4 py-2.5 rounded-xl border border-gray-300 text-sm">Annuler</a>
                        @endif
                        <button type="submit"
                                class="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                            {{ isset($employee) ? 'Enregistrer les modifications' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>

                {{-- Liste --}}
                <div class="bg-white p-5 rounded-2xl border border-gray-200 space-y-3">
                    <h2 class="font-bold text-base">Liste ({{ $employees->count() }})</h2>

                    @forelse($employees as $item)
                        <div class="p-3 rounded-xl border border-gray-100 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-sm">{{ $item->name }} {{ $item->prenoms }}</p>
                                <p class="text-xs text-slate-500">{{ $item->email }}</p>
                                @if($item->poste)
                                    <p class="text-xs text-slate-700 font-medium mt-0.5">Poste : {{ $item->poste }}</p>
                                @endif
                                @if($item->matricule)
                                    <p class="text-xs text-emerald-700 font-mono mt-0.5">Matricule : {{ $item->matricule }}</p>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                <a href="{{ route('employees.edit', $item->id) }}"
                                   class="px-2.5 py-1 rounded-lg bg-gray-100 text-xs font-medium">Modifier</a>

                                <form action="{{ route('employees.destroy', $item->id) }}" method="POST"
                                      onsubmit="return confirm('Supprimer cet employé ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2.5 py-1 rounded-lg bg-red-50 text-red-700 text-xs font-medium">
                                        Supprimer
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Aucun employé enregistré.</p>
                    @endforelse
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    if (window.lucide) {
        lucide.createIcons();
    }
</script>
</body>
</html>
