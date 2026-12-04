<x-app-layout title="Create Task">
    <div class="mx-auto max-w-2xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">New Task</h2>
            <p class="mt-1 text-sm text-slate-400">Define a clear objective. XP is awarded automatically upon first completion.</p>

            <form method="POST" action="{{ route('tasks.store') }}" class="mt-6">
                @csrf
                @include('tasks._form')

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('tasks.index') }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Create Task</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
