@props([
    'target' => null,
    'label' => 'Memuat data...',
    'spinnerClass' => 'text-indigo-600 dark:text-indigo-400',
])

<div
    wire:loading
    @if ($target) wire:target="{{ $target }}" @endif
    {{ $attributes->merge(['class' => 'absolute inset-0 bg-white/60 dark:bg-slate-900/60 backdrop-blur-[1px] flex items-center justify-center z-10 transition']) }}
>
    <div class="flex items-center gap-2.5 px-4 py-2.5 bg-white/95 dark:bg-slate-800/95 text-slate-800 dark:text-slate-100 border border-gray-200 dark:border-slate-700 rounded-xl shadow-lg dark:shadow-2xl text-xs font-semibold">
        <svg class="animate-spin w-4 h-4 {{ $spinnerClass }}" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span>{{ $label }}</span>
    </div>
</div>
