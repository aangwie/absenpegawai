@extends('layouts.app')

@section('title', 'Manajemen User')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Manajemen user</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Kelola akun administrator yang dapat mengakses panel ini.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Tambah Admin
        </a>
    </div>

    <x-data-table
        :paginator="$users"
        :action="route('admin.users.index')"
        :search="$search"
        :per-page="$perPage"
        search-placeholder="Cari nama, email, atau nomor HP admin"
        title="Daftar admin"
        :subtitle="$users->total().' admin terdaftar'"
        card-class="card-soft-sky"
        empty-message="Belum ada admin yang cocok dengan pencarian."
    >
        <x-slot:actions>
            <span class="badge bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">
                <x-icon name="shield-check" class="size-3.5" />
                Akses penuh
            </span>
        </x-slot:actions>

        @if ($users->isEmpty())
            <div class="p-10 text-center">
                <x-icon name="shield-check" class="mx-auto size-9 text-slate-300" />
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-400">Belum ada admin</p>
                <p class="text-xs text-slate-400 dark:text-slate-500">Tambahkan admin lain agar pengelolaan aplikasi bisa dibagi.</p>
                <a href="{{ route('admin.users.create') }}" class="btn-primary mt-4">Tambah Admin</a>
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                    <tr>
                        <th class="table-th">Admin</th>
                        <th class="table-th">Status</th>
                        <th class="table-th">Dibuat</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    @foreach ($users as $user)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/60">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-700 dark:text-brand-300">
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <p class="font-semibold text-slate-900 dark:text-slate-100">
                                            {{ $user->name }}
                                            @if ($user->is(auth()->user()))
                                                <span class="badge ml-1 bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-600/20 dark:ring-brand-500/30">Anda</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $user->phone ?: 'Nomor HP belum diisi' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td">
                                @if ($user->is_active)
                                    <span class="badge bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30">Aktif</span>
                                @else
                                    <span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 ring-slate-200 dark:ring-slate-700">Nonaktif</span>
                                @endif
                            </td>
                            <td class="table-td">
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $user->created_at?->translatedFormat('d M Y') ?: '—' }}</span>
                            </td>
                            <td class="table-td">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn-ghost !px-2 !py-1.5 text-xs" title="Edit admin">
                                        <x-icon name="pencil" class="size-4" />
                                        Edit
                                    </a>
                                    @if (! $user->is(auth()->user()))
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                              onsubmit="return confirm('Hapus admin {{ $user->name }}? Admin tersebut tidak akan bisa masuk lagi.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-ghost !px-2 !py-1.5 text-xs text-rose-600 dark:text-rose-400" title="Hapus admin">
                                                <x-icon name="trash" class="size-4" />
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-data-table>
@endsection
