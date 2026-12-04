<x-app-layout title="Admin · Edit Challenge">
    <div class="mx-auto max-w-2xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">Edit Challenge Definition</h2>

            <form method="POST" action="{{ route('admin.quests.update', $quest) }}" class="mt-6">
                @csrf @method('PUT')
                @include('admin.quests._form', ['quest' => $quest])
                <div class="mt-6 flex justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('admin.quests.index') }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
