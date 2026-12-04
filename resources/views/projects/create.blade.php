<x-app-layout title="Create Project">
    <div class="mx-auto max-w-2xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">New Project</h2>
            <p class="mt-1 text-sm text-slate-400">Organize related tasks into a tracked campaign.</p>

            <form method="POST" action="{{ route('projects.store') }}" class="mt-6">
                @csrf
                @include('projects._form')
                <div class="mt-6 flex justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('projects.index') }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Create Project</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
