<x-app-layout title="Admin · Create Achievement">
    <div class="mx-auto max-w-2xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">New Achievement Definition</h2>
            <form method="POST" action="{{ route('admin.achievements.store') }}" class="mt-6">
                @csrf
                @include('admin.achievements._form')
                <div class="mt-6 flex justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('admin.achievements.index') }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Create Achievement</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
