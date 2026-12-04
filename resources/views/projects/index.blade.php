<x-app-layout title="Projects">
    <!-- Illustrated Projects Campaign Banner -->
    <div class="qb-card relative mb-6 overflow-hidden p-5 sm:p-6">
        <img src="{{ asset('images/banner-projects.jpg') }}" alt="" aria-hidden="true"
             class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right opacity-50">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0d1424] via-[#0d1424]/85 to-transparent"></div>

        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-white">Projects &amp; Campaigns</h2>
                <p class="mt-1 text-sm text-slate-300">Group tasks into milestones, track completion percentage, and unlock Project Finisher.</p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <a href="{{ route('projects.index') }}"
                       class="rounded-lg border px-3 py-1 text-xs font-medium backdrop-blur-xs {{ ! $statusFilter ? 'border-blue-500/50 bg-blue-500/20 text-blue-200' : 'border-slate-700/80 bg-[#0b1120]/75 text-slate-300 hover:text-white' }}">
                        All
                    </a>
                    @foreach (\App\Enums\ProjectStatus::cases() as $ps)
                        <a href="{{ route('projects.index', ['status' => $ps->value]) }}"
                           class="rounded-lg border px-3 py-1 text-xs font-medium backdrop-blur-xs {{ $statusFilter === $ps->value ? 'border-blue-500/50 bg-blue-500/20 text-blue-200' : 'border-slate-700/80 bg-[#0b1120]/75 text-slate-300 hover:text-white' }}">
                            {{ $ps->label() }}
                        </a>
                    @endforeach
                </div>
            </div>

            <a href="{{ route('projects.create') }}" class="qb-btn-primary shrink-0">
                <x-icon name="plus" class="h-4 w-4" />
                <span>New Project</span>
            </a>
        </div>
    </div>

    @if ($projects->isEmpty())
        <x-empty-state icon="briefcase" title="No projects found" description="Group related tasks into projects to track completion percentage and unlock Project Finisher." :actionUrl="route('projects.create')" actionLabel="Create Project" />
    @else
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($projects as $project)
                @php $pct = $project->progressPercentage(); @endphp
                <div class="qb-card flex flex-col justify-between p-5">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('projects.show', $project) }}" class="text-base font-bold text-white hover:text-blue-300">
                                {{ $project->name }}
                            </a>
                            <span class="shrink-0 rounded border px-2 py-0.5 text-[11px] font-semibold {{ $project->status->badgeClasses() }}">
                                {{ $project->status->label() }}
                            </span>
                        </div>

                        <p class="mt-2 line-clamp-2 text-sm text-slate-400">
                            {{ $project->description ?: 'No description added.' }}
                        </p>

                        <div class="mt-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-400">{{ $project->completed_tasks_count }} / {{ $project->tasks_count }} tasks done</span>
                                <span class="font-semibold text-teal-300">{{ $pct }}%</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-800">
                                <div class="h-full rounded-full bg-gradient-to-r from-blue-500 to-teal-400" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-slate-800 pt-3.5 text-xs text-slate-400">
                        <span>
                            @if ($project->ends_at)
                                Target: {{ $project->ends_at->format('M j, Y') }}
                            @else
                                Open schedule
                            @endif
                        </span>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('projects.show', $project) }}" class="font-medium text-blue-400 hover:text-blue-300">Open</a>
                            <a href="{{ route('projects.edit', $project) }}" class="text-slate-400 hover:text-white">Edit</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">{{ $projects->links() }}</div>
    @endif
</x-app-layout>
