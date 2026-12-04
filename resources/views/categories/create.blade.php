<x-app-layout title="Create Category">
    <div class="mx-auto max-w-xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">New Personal Category</h2>
            <p class="mt-1 text-sm text-slate-400">Choose a safe predefined color and icon for your tasks.</p>

            <form method="POST" action="{{ route('categories.store') }}" class="mt-6">
                @csrf
                @include('categories._form')
                <div class="mt-6 flex justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('categories.index') }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Create Category</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
