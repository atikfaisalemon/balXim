<ul class="space-y-2">
    @forelse ($entries as $entry)
        <li>{{ $entry->created_at?->format('d M Y, h:i A') }} · {{ $entry->action }}</li>
    @empty
        <li>No customer activity recorded.</li>
    @endforelse
</ul>
