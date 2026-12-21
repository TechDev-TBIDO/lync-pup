<x-layouts.admin title="Security Log">
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Security Log</h1>
                <p class="text-sm text-gray-500">Sign-ins, failures, lockouts, denied access and exports. Passwords and tokens are never recorded.</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <select name="event" class="rounded-lg border-gray-300 text-sm" onchange="this.form.submit()">
                    <option value="">All events</option>
                    @foreach ($eventTypes as $type)
                        <option value="{{ $type }}" @selected(request('event') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-2">Time</th>
                        <th class="px-3 py-2">Event</th>
                        <th class="px-3 py-2">User</th>
                        <th class="px-3 py-2">IP</th>
                        <th class="px-3 py-2">Request</th>
                        <th class="px-3 py-2">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($events as $event)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-2">{{ $event->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-3 py-2 font-medium">{{ $event->event }}</td>
                            <td class="px-3 py-2">{{ $event->user_id ? '#'.$event->user_id.' ('.$event->role.')' : '-' }}</td>
                            <td class="px-3 py-2">{{ $event->ip }}</td>
                            <td class="px-3 py-2">{{ $event->method }} {{ $event->path }}</td>
                            <td class="px-3 py-2 text-gray-600">{{ $event->detail ? json_encode($event->detail) : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-6 text-center text-gray-500">No events recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $events->links() }}
    </div>
</x-layouts.admin>
