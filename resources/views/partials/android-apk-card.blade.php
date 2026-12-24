@php
    $androidApks = collect($androidRelease['apks'] ?? []);
@endphp

<div class="card card-body card-soft-sky flex h-full flex-col">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Unduh aplikasi Android</h3>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Versi terbaru <strong class="text-slate-700 dark:text-slate-300">{{ $androidRelease['latest_version_name'] ?? '' }}</strong>.
                Pilih sesuai arsitektur perangkat Anda.
            </p>
        </div>
        <span class="stat-icon bg-white text-sky-600 shadow-sm dark:bg-white/10 dark:text-sky-300"><x-icon name="download" /></span>
    </div>

    <div class="mt-4 space-y-2">
        @foreach ($androidApks as $apk)
            <a href="{{ $apk['url'] }}"
               class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white/70 dark:bg-slate-900/40 px-3 py-2.5 text-xs transition hover:border-brand-300 hover:bg-white dark:hover:border-brand-500/40 dark:hover:bg-slate-900">
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $apk['abi'] }}</span>
                    <span class="mt-0.5 block text-slate-500 dark:text-slate-400">{{ $apk['label'] }}</span>
                </span>
                <span class="inline-flex shrink-0 items-center gap-1 font-semibold text-brand-700 dark:text-brand-300">
                    <x-icon name="download" class="size-4" />
                    Unduh
                </span>
            </a>
        @endforeach
    </div>

    <p class="mt-3 text-[11px] text-slate-500 dark:text-slate-400 sm:mt-auto sm:pt-3">
        Hanya tersedia dua arsitektur: <strong>arm64-v8a</strong> dan <strong>armeabi-v7a</strong>.
        Aplikasi versi lama akan diminta memperbarui otomatis.
    </p>
</div>
