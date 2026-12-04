<x-app-layout title="Admin · Edit Global Category">
    <div class="mx-auto max-w-xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">Edit Global Category</h2>
            <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="mt-6">
                @csrf @method('PUT')
                @include('categories._form', ['category' => $category])
                <div class="mt-6 flex justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('admin.categories.index') }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
