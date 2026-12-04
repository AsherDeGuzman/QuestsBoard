<x-app-layout :title="$task->title">
    @php $tz = auth()->user()->timezone ?: 'UTC'; @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('tasks.index') }}" class="text-sm font-medium text-slate-400 hover:text-white">← Back to Tasks</a>

        <div class="flex flex-wrap items-center gap-2">
            @if (in_array($task->status, [\App\Enums\TaskStatus::Pending, \App\Enums\TaskStatus::Rejected], true))
                <form method="POST" action="{{ route('tasks.start', $task) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="qb-btn-secondary">Start Working</button>
                </form>
            @endif

            @if ($task->canSubmitForReview())
                <a href="#submit-proof" class="qb-btn-teal">
                    <x-icon name="check" class="h-4 w-4" />
                    <span>{{ $task->isRejected() ? 'Resubmit Proof' : 'Submit Proof for Review' }}</span>
                </a>
            @elseif ($task->isPendingReview())
                <form method="POST" action="{{ route('tasks.withdraw-review', $task) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="qb-btn-secondary">Withdraw Submission</button>
                </form>
            @elseif ($task->isArchived())
                <form method="POST" action="{{ route('tasks.reopen', $task) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="qb-btn-secondary">Reopen Task</button>
                </form>
            @endif

            @if (! $task->isCompleted() && ! $task->isArchived())
                <form method="POST" action="{{ route('tasks.archive', $task) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="qb-btn-secondary">Archive</button>
                </form>
            @endif

            @if (! $task->isCompleted())
                <a href="{{ route('tasks.edit', $task) }}" class="qb-btn-primary">Edit</a>
            @endif
        </div>
    </div>

    <!-- Admin Review Status Banner -->
    @if ($task->isPendingReview())
        <div class="mb-6 rounded-xl border border-amber-500/35 bg-amber-500/10 p-4">
            <div class="flex items-start gap-3">
                <x-icon name="clipboard" class="mt-0.5 h-5 w-5 shrink-0 text-amber-300" />
                <div>
                    <h3 class="text-sm font-semibold text-amber-200">Awaiting Administrator Review</h3>
                    <p class="mt-0.5 text-xs text-amber-200/80">
                        Submitted {{ $task->submitted_at?->copy()->setTimezone($tz)->format('M j, Y g:i A') ?? 'recently' }} with {{ $task->proofs->count() }} proof {{ \Illuminate\Support\Str::plural('file', $task->proofs->count()) }}.
                        An administrator will inspect your proof, decide if the task is completed, and assign your XP reward.
                    </p>
                </div>
            </div>
        </div>
    @elseif ($task->isRejected())
        <div class="mb-6 rounded-xl border border-rose-500/40 bg-rose-500/10 p-4">
            <div class="flex items-start gap-3">
                <x-icon name="x" class="mt-0.5 h-5 w-5 shrink-0 text-rose-300" />
                <div>
                    <h3 class="text-sm font-semibold text-rose-200">Revision Requested by Administrator</h3>
                    <p class="mt-1 text-sm text-rose-100">{{ $task->review_notes }}</p>
                    <p class="mt-1.5 text-xs text-rose-300/80">
                        Reviewed by {{ $task->reviewer?->name ?? 'Admin' }}
                        @if ($task->reviewed_at)
                            on {{ $task->reviewed_at->copy()->setTimezone($tz)->format('M j, Y g:i A') }}
                        @endif
                        · Upload updated proof below to resubmit for review.
                    </p>
                </div>
            </div>
        </div>
    @elseif ($task->isCompleted())
        <div class="mb-6 rounded-xl border border-teal-500/35 bg-teal-500/10 p-4">
            <div class="flex items-start gap-3">
                <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-teal-300" />
                <div>
                    <h3 class="text-sm font-semibold text-teal-200">Verified &amp; Completed by Administrator (+{{ $task->xp_reward ?? 0 }} XP)</h3>
                    @if ($task->review_notes)
                        <p class="mt-1 text-sm text-teal-100">Admin feedback: {{ $task->review_notes }}</p>
                    @endif
                    <p class="mt-1 text-xs text-teal-300/80">
                        Approved by {{ $task->reviewer?->name ?? 'Administrator' }}
                        @if ($task->reviewed_at)
                            on {{ $task->reviewed_at->copy()->setTimezone($tz)->format('M j, Y g:i A') }}
                        @endif
                    </p>
                </div>
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-8">
            <!-- Task Core Card -->
            <div class="qb-card p-6">
                <div class="flex flex-wrap items-center gap-2.5">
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
                    @else
                        <span class="inline-flex rounded border border-amber-500/30 bg-amber-500/10 px-2.5 py-0.5 text-xs font-semibold text-amber-300">
                            XP Decided on Admin Review
                        </span>
                    @endif
                </div>

                <h2 class="mt-4 text-2xl font-bold text-white">{{ $task->title }}</h2>

                <div class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-300">
                    {{ $task->description ?: 'No description provided for this task.' }}
                </div>

                @if ($task->submission_note)
                    <div class="mt-5 rounded-xl border border-slate-800 bg-slate-900/70 p-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Your Submission Note</h3>
                        <p class="mt-1.5 whitespace-pre-line text-sm text-slate-200">{{ $task->submission_note }}</p>
                    </div>
                @endif
            </div>

            <!-- Proof of Completion & Admin Submission Section -->
            <div id="submit-proof" class="qb-card p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Proof of Completion</h3>
                        <p class="mt-0.5 text-xs text-slate-400">
                            Upload images or files showing your completed work. An admin reviews your proof to verify completion and assign XP.
                        </p>
                    </div>
                    <span class="rounded-md border border-slate-700 bg-slate-900 px-2.5 py-1 text-xs font-semibold text-slate-300">
                        {{ $task->proofs->count() }} {{ \Illuminate\Support\Str::plural('file', $task->proofs->count()) }} attached
                    </span>
                </div>

                <!-- Existing Proof Files -->
                @if ($task->proofs->isNotEmpty())
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($task->proofs as $proof)
                            <div class="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/70">
                                @if ($proof->isImage())
                                    <a href="{{ route('task-proofs.show', $proof) }}" target="_blank" rel="noopener" class="block aspect-video overflow-hidden bg-slate-950">
                                        <img src="{{ route('task-proofs.show', $proof) }}"
                                             alt="{{ $proof->original_name }}"
                                             class="h-full w-full object-cover transition-transform duration-200 hover:scale-105">
                                    </a>
                                @else
                                    <div class="flex aspect-video flex-col items-center justify-center bg-slate-950/70 p-4 text-center">
                                        <span class="rounded-lg border border-blue-500/30 bg-blue-500/15 px-3 py-1.5 text-sm font-bold text-blue-300">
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
                                        <p class="text-[11px] text-slate-500">{{ $proof->formattedSize() }}</p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <a href="{{ route('task-proofs.show', ['proof' => $proof, 'download' => 1]) }}"
                                           class="rounded-md border border-slate-700 bg-slate-800 px-2 py-1 text-[11px] font-medium text-slate-200 hover:bg-slate-700">
                                            Download
                                        </a>
                                        @if (! $task->isCompleted() && ! $task->isPendingReview())
                                            <form method="POST" action="{{ route('task-proofs.destroy', $proof) }}"
                                                  onsubmit="return confirm('Remove this proof file?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="rounded-md border border-rose-500/30 bg-rose-500/10 px-2 py-1 text-[11px] font-medium text-rose-300 hover:bg-rose-500/20">
                                                    Remove
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Submission Form -->
                @if ($task->canSubmitForReview())
                    <form method="POST"
                          action="{{ route('tasks.submit-review', $task) }}"
                          enctype="multipart/form-data"
                          class="mt-5 space-y-4 border-t border-slate-800 pt-5"
                          x-data="{ files: [] }">
                        @csrf

                        <div>
                            <label for="proofs" class="qb-label">
                                Upload Proof (Images or Files)
                                @if ($task->proofs->isEmpty())
                                    <span class="text-rose-400">*</span>
                                @endif
                            </label>
                            <input id="proofs"
                                   name="proofs[]"
                                   type="file"
                                   multiple
                                   @if ($task->proofs->isEmpty()) required @endif
                                   accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.txt,.md,.csv,.xls,.xlsx,.ppt,.pptx,.zip"
                                   @change="files = Array.from($event.target.files)"
                                   class="block w-full cursor-pointer rounded-xl border border-dashed border-slate-700 bg-slate-900/70 px-4 py-3 text-sm text-slate-300 file:mr-4 file:rounded-lg file:border-0 file:bg-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:border-blue-500/60 hover:file:bg-blue-500">
                            <p class="mt-1.5 text-xs text-slate-500">
                                Accepted: JPG, PNG, GIF, WebP, PDF, DOC/DOCX, TXT, MD, CSV, XLS/XLSX, PPT/PPTX, ZIP · Up to 5 files, 10 MB each.
                            </p>

                            <template x-if="files.length > 0">
                                <ul class="mt-2.5 space-y-1 rounded-lg border border-slate-800 bg-slate-900/80 p-2.5 text-xs text-slate-300">
                                    <template x-for="f in files" :key="f.name">
                                        <li class="flex items-center justify-between gap-2">
                                            <span class="truncate font-medium text-teal-300" x-text="f.name"></span>
                                            <span class="shrink-0 text-slate-500" x-text="(f.size / 1024).toFixed(1) + ' KB'"></span>
                                        </li>
                                    </template>
                                </ul>
                            </template>
                        </div>

                        <div>
                            <label for="submission_note" class="qb-label">Completion Note for Admin (Optional)</label>
                            <textarea id="submission_note"
                                      name="submission_note"
                                      rows="3"
                                      maxlength="2000"
                                      class="qb-input"
                                      placeholder="Summarize what you completed, links/context, or how the attached proof verifies your work...">{{ old('submission_note', $task->submission_note ?? '') }}</textarea>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-slate-400">
                                Once submitted, an admin reviews your proof, confirms completion, and decides your XP.
                            </p>
                            <button type="submit" class="qb-btn-teal">
                                <x-icon name="check" class="h-4 w-4" />
                                <span>{{ $task->isRejected() ? 'Resubmit for Admin Review' : 'Submit for Admin Review' }}</span>
                            </button>
                        </div>
                    </form>
                @elseif ($task->proofs->isEmpty())
                    <p class="mt-4 text-sm text-slate-400">No proof files attached.</p>
                @endif
            </div>

            <!-- Progression Feedback Card -->
            <div class="qb-card p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">XP &amp; Progression Audit</h3>
                @if ($xpEntry)
                    <div class="mt-3 flex items-center justify-between rounded-xl border border-teal-500/30 bg-teal-500/10 p-4">
                        <div>
                            <p class="text-sm font-semibold text-teal-200">Admin-Approved XP Recorded in Ledger</p>
                            <p class="mt-0.5 text-xs text-teal-300/80">
                                Awarded on {{ $xpEntry->created_at->copy()->setTimezone($tz)->format('M j, Y g:i A') }}
                                · Key: <code class="text-teal-200">{{ $xpEntry->idempotency_key }}</code>
                            </p>
                        </div>
                        <span class="text-lg font-bold text-teal-300">+{{ $xpEntry->amount }} XP</span>
                    </div>
                    <p class="mt-2.5 text-xs text-slate-400">
                        Idempotency rule: each task can only be approved and rewarded once in the immutable XP ledger.
                    </p>
                @else
                    <p class="mt-2 text-sm text-slate-400">
                        Submit proof of completion above. When an administrator approves this task, your admin-decided XP reward will be recorded atomically, updating your daily streak, active quests, and achievements.
                    </p>
                @endif
            </div>
        </div>

        <div class="space-y-6 lg:col-span-4">
            <div class="qb-card p-5">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Task Details</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Category</dt>
                        <dd class="font-medium text-slate-200">{{ $task->category?->name ?? 'Uncategorized' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Project</dt>
                        <dd class="font-medium text-slate-200">
                            @if ($task->project)
                                <a href="{{ route('projects.show', $task->project) }}" class="text-blue-400 hover:underline">{{ $task->project->name }}</a>
                            @else
                                None
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Due Date</dt>
                        <dd class="font-medium {{ $task->isOverdue() ? 'text-rose-300' : 'text-slate-200' }}">
                            {{ $task->due_at ? $task->due_at->copy()->setTimezone($tz)->format('M j, Y g:i A') : 'No due date' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Estimated Effort</dt>
                        <dd class="font-medium text-slate-200">{{ $task->estimated_minutes ? $task->estimated_minutes.' min' : 'Not set' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Submitted At</dt>
                        <dd class="font-medium text-slate-200">
                            {{ $task->submitted_at ? $task->submitted_at->copy()->setTimezone($tz)->format('M j, Y g:i A') : '—' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Reviewed By</dt>
                        <dd class="font-medium text-slate-200">{{ $task->reviewer?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Completed At</dt>
                        <dd class="font-medium text-slate-200">
                            {{ $task->completed_at ? $task->completed_at->copy()->setTimezone($tz)->format('M j, Y g:i A') : '—' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Created</dt>
                        <dd class="text-slate-300">{{ $task->created_at->copy()->setTimezone($tz)->format('M j, Y') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="qb-card border-rose-500/20 p-5">
                <h3 class="text-sm font-semibold text-rose-300">Danger Zone</h3>
                <p class="mt-1 text-xs text-slate-400">Deleting a task removes it and its attached proof files, while preserving any previously earned XP ledger entries.</p>
                <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="mt-4"
                      onsubmit="return confirm('Delete this task permanently? Historical XP entries will be preserved.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="qb-btn-danger w-full text-xs">Delete Task</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
