<x-app-layout title="Admin · Global Categories">
    <div class="mb-6 flex items-center justify-between gap-3">
        <p class="text-sm text-slate-400">Global categories are available to all adventurers across QuestBoard.</p>
        <a href="{{ route('admin.categories.create') }}" class="qb-btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            <span>New Global Category</span>
        </a>
    </div>

    <div class="qb-card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
            <thead class="bg-slate-900/60 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-5 py-3.5">Category</th>
                    <th class="px-5 py-3.5">Color / Icon</th>
                    <th class="px-5 py-3.5">Linked Tasks</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                @forelse ($globalCategories as $cat)
                    @php $style = $cat->colorStyle(); @endphp
                    <tr>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-lg border {{ $style['bg'] }} {{ $style['text'] }} {{ $style['border'] }}">
                                    <x-icon :name="$cat->icon" class="h-4 w-4" />
                                </div>
                                <span class="font-semibold text-white">{{ $cat->name }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-400">{{ $cat->color }} · {{ $cat->icon }}</td>
                        <td class="px-5 py-3.5 text-slate-300">{{ $cat->tasks_count }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex gap-2">
                                <a href="{{ route('admin.categories.edit', $cat) }}" class="qb-btn-secondary px-2.5 py-1.5 text-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}"
                                      onsubmit="return confirm('Delete global category &quot;{{ addslashes($cat->name) }}&quot;? Linked tasks will be preserved as uncategorized.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="qb-btn-danger px-2.5 py-1.5 text-xs">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-slate-400">No global categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $globalCategories->links() }}</div>
</x-app-layout>
