<x-app-layout title="Admin · Edit Achievement">
    <div class="mx-auto max-w-2xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">Edit Achievement Definition</h2>
            <form method="POST" action="{{ route('admin.achievements.update', $achievement) }}" class="mt-6">
                @csrf @method('PUT')
                @include('admin.achievements._form', ['achievement' => $achievement])
                <div class="mt-6 flex justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('admin.achievements.index') }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
