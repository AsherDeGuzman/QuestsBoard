<x-app-layout title="Admin · Create Challenge">
    <div class="mx-auto max-w-2xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">New Challenge Definition</h2>
            <p class="mt-1 text-sm text-slate-400">Create as Draft to review first, or publish immediately as Active.</p>

            <form method="POST" action="{{ route('admin.quests.store') }}" class="mt-6">
                @csrf
                @include('admin.quests._form')
                <div class="mt-6 flex justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('admin.quests.index') }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Save Challenge</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
