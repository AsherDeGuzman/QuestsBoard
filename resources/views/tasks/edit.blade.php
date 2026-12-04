<x-app-layout title="Edit Task">
    <div class="mx-auto max-w-2xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">Edit Task</h2>
            <p class="mt-1 text-sm text-slate-400">Update details, schedule, category, or priority.</p>

            <form method="POST" action="{{ route('tasks.update', $task) }}" class="mt-6">
                @csrf
                @method('PUT')
                @include('tasks._form', ['task' => $task])

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-800 pt-5">
                    <a href="{{ route('tasks.show', $task) }}" class="qb-btn-secondary">Cancel</a>
                    <button type="submit" class="qb-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
