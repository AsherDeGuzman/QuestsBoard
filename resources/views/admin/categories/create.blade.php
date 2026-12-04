<x-app-layout title="Admin · New Global Category">
    <div class="mx-auto max-w-xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">Create Global Category</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="mt-6">
                @csrf
                @include('categories._form')
                <div class="mt-6 flex justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('admin.categories.index') }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Create Global Category</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
