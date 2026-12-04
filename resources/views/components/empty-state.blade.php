@props(['icon' => 'folder', 'title' => 'Nothing here yet', 'description' => '', 'actionUrl' => null, 'actionLabel' => null])

<div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-700/80 bg-slate-900/40 px-6 py-10 text-center">
    <div class="relative mb-3 flex items-center justify-center">
        <div class="absolute inset-0 rounded-full bg-teal-400/15 blur-xl"></div>
        <img src="{{ asset('images/companion-pip.png') }}" alt="Pip"
             class="relative h-20 w-20 object-contain drop-shadow-[0_8px_14px_rgba(2,6,23,0.7)]">
    </div>
    <h3 class="text-base font-semibold text-slate-100">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-md text-sm text-slate-400">{{ $description }}</p>
    @endif
    @if ($actionUrl && $actionLabel)
        <a href="{{ $actionUrl }}" class="qb-btn-primary mt-5">
            <x-icon name="plus" class="h-4 w-4" />
            <span>{{ $actionLabel }}</span>
        </a>
    @endif
</div>
