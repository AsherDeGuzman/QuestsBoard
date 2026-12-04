<x-app-layout :title="'Review: '.$task->title">
    @php $tz = auth()->user()->timezone ?: 'UTC'; @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.task-reviews.index') }}" class="text-sm font-medium text-slate-400 hover:text-white">← Back to Task Reviews</a>
        <a href="{{ route('admin.users.show', $task->user) }}" class="qb-btn-secondary px-3 py-1.5 text-xs">
            View User Profile ({{ '@'.$task->user->username }})
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Left Column: Task Info & Submitted Proofs -->
        <div class="space-y-6 lg:col-span-7">
            <div class="qb-card p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded border px-2.5 py-0.5 text-xs font-semibold {{ $task->status->badgeClasses() }}">
                        {{ $task->status->label() }}
                    </span>
                    <span class="inline-flex rounded border px-2.5 py-0.5 text-xs font-semibold {{ $task->priority->badgeClasses() }}">
                        {{ $task->priority->label() }} Priority
                    </span>
                    @if ($task->xp_reward !== null)
                        <span class="inline-flex rounded border border-teal-500/40 bg-teal-500/15 px-2.5 py-0.5 text-xs font-semibold text-teal-300">
                            +{{ $task->xp_reward }} XP Awarded
                        </span>
                    @endif
                </div>

                <h2 class="mt-4 text-2xl font-bold text-white">{{ $task->title }}</h2>

                <div class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-300">
                    {{ $task->description ?: 'No description provided.' }}
                </div>

                @if ($task->submission_note)
                    <div class="mt-5 rounded-xl border border-blue-500/25 bg-blue-500/10 p-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-blue-300">User's Completion Note</h3>
                        <p class="mt-1.5 whitespace-pre-line text-sm text-slate-100">{{ $task->submission_note }}</p>
                    </div>
                @endif

                <dl class="mt-5 grid gap-3 border-t border-slate-800 pt-4 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-400">Submitted By</dt>
                        <dd class="mt-0.5 font-semibold text-white">{{ $task->user->name }} ({{ '@'.$task->user->username }})</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">Submitted At</dt>
                        <dd class="mt-0.5 font-medium text-slate-200">
                            {{ $task->submitted_at ? $task->submitted_at->copy()->setTimezone($tz)->format('M j, Y g:i A') : '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">Category / Project</dt>
                        <dd class="mt-0.5 font-medium text-slate-200">
                            {{ $task->category?->name ?? 'Uncategorized' }}
                            @if ($task->project)
                                · {{ $task->project->name }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">Due Date / Effort</dt>
                        <dd class="mt-0.5 font-medium text-slate-200">
                            {{ $task->due_at ? $task->due_at->copy()->setTimezone($tz)->format('M j, Y g:i A') : 'No due date' }}
                            @if ($task->estimated_minutes)
                                · ~{{ $task->estimated_minutes }} min
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Proof Gallery -->
            <div class="qb-card p-6">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Submitted Proof of Completion</h3>
                        <p class="mt-0.5 text-xs text-slate-400">Click any image to inspect full resolution, or download attached documents/files.</p>
                    </div>
                    <span class="rounded-md border border-slate-700 bg-slate-900 px-2.5 py-1 text-xs font-semibold text-slate-300">
                        {{ $task->proofs->count() }} {{ \Illuminate\Support\Str::plural('file', $task->proofs->count()) }}
                    </span>
                </div>

                @if ($task->proofs->isEmpty())
                    <div class="mt-4 rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-200">
                        No proof files are currently attached to this task.
                    </div>
                @else
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach ($task->proofs as $proof)
                            <div class="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/75">
                                @if ($proof->isImage())
                                    <a href="{{ route('task-proofs.show', $proof) }}" target="_blank" rel="noopener" class="block aspect-video overflow-hidden bg-slate-950">
                                        <img src="{{ route('task-proofs.show', $proof) }}"
                                             alt="{{ $proof->original_name }}"
                                             class="h-full w-full object-cover transition-transform duration-200 hover:scale-105">
                                    </a>
                                @else
                                    <div class="flex aspect-video flex-col items-center justify-center bg-slate-950/75 p-4 text-center">
                                        <span class="rounded-lg border border-blue-500/35 bg-blue-500/15 px-3 py-1.5 text-sm font-bold text-blue-300">
                                            {{ $proof->extension() }}
                                        </span>
                                        <p class="mt-2 max-w-full truncate text-xs text-slate-400">{{ $proof->original_name }}</p>
                                    </div>
                                @endif

                                <div class="flex items-center justify-between gap-2 border-t border-slate-800 p-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-slate-200" title="{{ $proof->original_name }}">
                                            {{ $proof->original_name }}
                                        </p>
                                        <p class="text-[11px] text-slate-500">
                                            {{ $proof->formattedSize() }} · {{ $proof->mime_type ?: 'file' }}
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        @if ($proof->isImage())
                                            <a href="{{ route('task-proofs.show', $proof) }}" target="_blank" rel="noopener"
                                               class="rounded-md border border-slate-700 bg-slate-800 px-2 py-1 text-[11px] font-medium text-blue-300 hover:bg-slate-700">
                                                Open
                                            </a>
                                        @endif
                                        <a href="{{ route('task-proofs.show', ['proof' => $proof, 'download' => 1]) }}"
                                           class="rounded-md border border-slate-700 bg-slate-800 px-2 py-1 text-[11px] font-medium text-slate-200 hover:bg-slate-700">
                                            Download
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Right Column: Admin Decision Panel -->
        <div class="space-y-6 lg:col-span-5">
            @if ($task->isPendingReview())
                <!-- Approve & Award XP Form -->
                <div class="qb-card border-teal-500/30 p-6" x-data="{ xp: {{ old('xp_reward', $suggestedXp) }} }">
                    <div class="flex items-center gap-2">
                        <x-icon name="check" class="h-5 w-5 text-teal-400" />
                        <h3 class="text-base font-bold text-white">Approve Completion &amp; Assign XP</h3>
                    </div>
                    <p class="mt-1 text-xs text-slate-400">
                        Confirm this task is completed and decide the exact XP reward to award to {{ $task->user->name }}.
                    </p>

                    <form method="POST" action="{{ route('admin.task-reviews.approve', $task) }}" class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <div class="flex items-center justify-between">
                                <label for="xp_reward" class="qb-label">XP to Award <span class="text-rose-400">*</span></label>
                                <span class="mb-1.5 text-xs text-slate-400">Max cap: {{ $maxTaskXp }} XP</span>
                            </div>
                            <input id="xp_reward"
                                   name="xp_reward"
                                   type="number"
                                   min="1"
                                   max="{{ $maxTaskXp }}"
                                   required
                                   x-model="xp"
                                   class="qb-input text-base font-bold text-teal-300">

                            <!-- Admin Reference Presets -->
                            <div class="mt-2.5">
                                <p class="text-[11px] text-slate-500">Quick reference guidelines (click to fill):</p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    @foreach (\App\Enums\TaskPriority::cases() as $p)
                                        @php $refXp = $priorityXpMap[$p->value] ?? $p->defaultXp(); @endphp
                                        <button type="button"
                                                @click="xp = {{ $refXp }}"
                                                class="rounded-md border px-2 py-1 text-[11px] font-semibold transition-colors {{ $task->priority === $p ? 'border-teal-500/50 bg-teal-500/15 text-teal-300' : 'border-slate-700 bg-slate-900 text-slate-300 hover:border-slate-600 hover:text-white' }}">
                                            {{ $p->label() }}: {{ $refXp }} XP
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="approve_review_notes" class="qb-label">Review Feedback (Optional)</label>
                            <textarea id="approve_review_notes"
                                      name="review_notes"
                                      rows="3"
                                      maxlength="2000"
                                      class="qb-input"
                                      placeholder="Optional praise or notes about why this XP amount was awarded...">{{ old('review_notes') }}</textarea>
                        </div>

                        <button type="submit" class="qb-btn-teal w-full justify-center py-2.5">
                            <x-icon name="check" class="h-4 w-4" />
                            <span>Approve &amp; Mark Completed (+<span x-text="xp || 0"></span> XP)</span>
                        </button>
                    </form>
                </div>

                <!-- Reject / Request Revision Form -->
                <div class="qb-card border-rose-500/30 p-6">
                    <div class="flex items-center gap-2">
                        <x-icon name="x" class="h-5 w-5 text-rose-400" />
                        <h3 class="text-base font-bold text-white">Not Completed / Request Revision</h3>
                    </div>
                    <p class="mt-1 text-xs text-slate-400">
                        Reject the submission if the proof is incomplete or insufficient. Zero XP will be awarded and the user will be notified to resubmit.
                    </p>

                    <form method="POST" action="{{ route('admin.task-reviews.reject', $task) }}" class="mt-4 space-y-4">
                        @csrf

                        <div>
                            <label for="reject_review_notes" class="qb-label">Reason / Required Revisions <span class="text-rose-400">*</span></label>
                            <textarea id="reject_review_notes"
                                      name="review_notes"
                                      rows="3"
                                      required
                                      minlength="3"
                                      maxlength="2000"
                                      class="qb-input"
                                      placeholder="Explain what proof is missing or what needs to be completed before approval...">{{ old('review_notes') }}</textarea>
                        </div>

                        <button type="submit" class="qb-btn-danger w-full justify-center py-2.5">
                            <x-icon name="x" class="h-4 w-4" />
                            <span>Reject &amp; Request Revision</span>
                        </button>
                    </form>
                </div>
            @else
                <!-- Already Reviewed Summary -->
                <div class="qb-card p-6">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Review Decision</h3>

                    @if ($task->isCompleted())
                        <div class="mt-4 rounded-xl border border-teal-500/35 bg-teal-500/10 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-teal-200">Approved &amp; Completed</span>
                                <span class="text-lg font-bold text-teal-300">+{{ $task->xp_reward ?? 0 }} XP</span>
                            </div>
                            <p class="mt-1 text-xs text-teal-300/80">
                                Reviewed by {{ $task->reviewer?->name ?? 'Administrator' }}
                                @if ($task->reviewed_at)
                                    on {{ $task->reviewed_at->copy()->setTimezone($tz)->format('M j, Y g:i A') }}
                                @endif
                            </p>
                            @if ($task->review_notes)
                                <p class="mt-2.5 border-t border-teal-500/20 pt-2.5 text-sm text-teal-100">{{ $task->review_notes }}</p>
                            @endif
                        </div>

                        @if ($xpEntry)
                            <p class="mt-3 text-xs text-slate-400">
                                Ledger Key: <code class="text-slate-300">{{ $xpEntry->idempotency_key }}</code>
                            </p>
                        @endif
                    @elseif ($task->isRejected())
                        <div class="mt-4 rounded-xl border border-rose-500/35 bg-rose-500/10 p-4">
                            <span class="text-sm font-bold text-rose-200">Revision Requested (0 XP)</span>
                            <p class="mt-1 text-xs text-rose-300/80">
                                Reviewed by {{ $task->reviewer?->name ?? 'Administrator' }}
                                @if ($task->reviewed_at)
                                    on {{ $task->reviewed_at->copy()->setTimezone($tz)->format('M j, Y g:i A') }}
                                @endif
                            </p>
                            @if ($task->review_notes)
                                <p class="mt-2.5 border-t border-rose-500/20 pt-2.5 text-sm text-rose-100">{{ $task->review_notes }}</p>
                            @endif
                        </div>
                        <p class="mt-3 text-xs text-slate-400">
                            Waiting for {{ $task->user->name }} to upload revised proof and resubmit.
                        </p>
                    @else
                        <p class="mt-3 text-sm text-slate-400">
                            This task is currently <strong>{{ $task->status->label() }}</strong> and has not been submitted for admin review yet.
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
