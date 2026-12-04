<x-app-layout title="Categories">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm text-slate-400">Organize your tasks using personal categories or shared platform categories.</p>
        </div>
        <a href="{{ route('categories.create') }}" class="qb-btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            <span>New Personal Category</span>
        </a>
    </div>

    <!-- Personal Categories -->
    <section class="mb-8">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-300">Your Personal Categories</h2>
        @if ($personalCategories->isEmpty())
            <x-empty-state icon="folder" title="No personal categories yet" description="Create custom categories with colors and icons tailored to your workflow." :actionUrl="route('categories.create')" actionLabel="Create Category" />
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($personalCategories as $category)
                    @php $style = $category->colorStyle(); @endphp
                    <div class="qb-card flex items-center justify-between gap-3 p-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border {{ $style['bg'] }} {{ $style['text'] }} {{ $style['border'] }}">
                                <x-icon :name="$category->icon" class="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-semibold text-white">{{ $category->name }}</h3>
                                <p class="text-xs text-slate-400">{{ $category->tasks_count }} linked task{{ $category->tasks_count === 1 ? '' : 's' }}</p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1.5">
                            <a href="{{ route('categories.edit', $category) }}" class="qb-btn-secondary px-2.5 py-1.5 text-xs">Edit</a>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                  onsubmit="return confirm('Delete category &quot;{{ addslashes($category->name) }}&quot;? Any {{ $category->tasks_count }} linked task(s) will remain intact as Uncategorized.');">
                                @csrf @method('DELETE')
                                <button type="submit" class="qb-btn-danger px-2.5 py-1.5 text-xs">Delete</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Global Categories -->
    <section>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Platform Global Categories</h2>
            <span class="text-xs text-slate-500">Managed by administrators</span>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($globalCategories as $category)
                @php $style = $category->colorStyle(); @endphp
                <div class="qb-card flex items-center justify-between gap-3 p-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border {{ $style['bg'] }} {{ $style['text'] }} {{ $style['border'] }}">
                            <x-icon :name="$category->icon" class="h-5 w-5" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="truncate text-sm font-semibold text-white">{{ $category->name }}</h3>
                            <p class="text-xs text-slate-400">{{ $category->tasks_count }} of your tasks</p>
                        </div>
                    </div>
                    <span class="rounded border border-slate-700 bg-slate-800 px-2 py-0.5 text-[11px] text-slate-400">Global</span>
                </div>
            @endforeach
        </div>
    </section>
</x-app-layout>
