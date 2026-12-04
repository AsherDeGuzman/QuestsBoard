<x-app-layout title="Notifications">
    @php $tz = auth()->user()->timezone ?: 'UTC'; @endphp

    <div class="mb-5 flex items-center justify-between gap-3">
        <p class="text-sm text-slate-400">Level-ups, completed quests, and unlocked achievement alerts.</p>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="qb-btn-secondary text-xs">Mark all as read</button>
            </form>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <x-empty-state icon="bell" title="No notifications yet" description="Complete tasks, level up, or unlock achievements to receive progression alerts here." />
    @else
        <div class="qb-card divide-y divide-slate-800/80 overflow-hidden">
            @foreach ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $isUnread = $notification->read_at === null;
                @endphp
                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between {{ $isUnread ? 'bg-blue-500/5' : '' }}">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $isUnread ? 'bg-amber-500/15 text-amber-300' : 'bg-slate-800 text-slate-400' }}">
                            <x-icon :name="$data['icon'] ?? ($data['category'] === 'level_up' ? 'crown' : ($data['category'] === 'quest_completed' ? 'flag' : 'trophy'))" class="h-5 w-5" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-semibold text-white">{{ $data['title'] ?? 'Notification' }}</h3>
                                @if ($isUnread)
                                    <span class="h-2 w-2 rounded-full bg-blue-400" title="Unread"></span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-sm text-slate-400">{{ $data['message'] ?? '' }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $notification->created_at->copy()->setTimezone($tz)->diffForHumans() }}</p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        @if (! empty($data['action_url']))
                            <a href="{{ $data['action_url'] }}" class="qb-btn-primary px-2.5 py-1.5 text-xs">View</a>
                        @endif
                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="qb-btn-secondary px-2.5 py-1.5 text-xs">Mark read</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-5">{{ $notifications->links() }}</div>
    @endif
</x-app-layout>
