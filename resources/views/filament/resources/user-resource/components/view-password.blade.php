<dl class="space-y-3">
    <div>
        <dt class="font-semibold">Username</dt>
        <dd>{{ $username }}</dd>
    </div>
    <div>
        <dt class="font-semibold">Password</dt>
        <dd>{{ $password ?? 'No recoverable password is available.' }}</dd>
    </div>
</dl>
