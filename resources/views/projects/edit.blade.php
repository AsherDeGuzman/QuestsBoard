<x-app-layout title="Edit Project">
    <div class="mx-auto max-w-2xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">Edit Project</h2>

            <form method="POST" action="{{ route('projects.update', $project) }}" class="mt-6">
                @csrf
                @method('PUT')
                @include('projects._form', ['project' => $project])
                <div class="mt-6 flex justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('projects.show', $project) }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
