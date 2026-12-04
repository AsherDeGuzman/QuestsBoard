@if (session('status'))
    <div x-data="{ show: true }" x-show="show" x-transition
         class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-teal-500/40 bg-teal-500/10 px-4 py-3 text-sm text-teal-200"
         role="status">
        <div class="flex items-start gap-2.5">
            <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-teal-400" />
            <span>{{ session('status') }}</span>
        </div>
        <button type="button" @click="show = false" class="text-teal-300/70 hover:text-teal-100" aria-label="Dismiss message">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-200" role="alert">
        <p class="font-semibold text-rose-100">Please review the following:</p>
        <ul class="mt-1.5 list-disc space-y-1 pl-5 text-rose-200/90">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
