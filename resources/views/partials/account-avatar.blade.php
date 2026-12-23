<span class="sn-account-avatar" aria-hidden="true">
    {{ $account->initials() }}
    @if ($version = $account->avatarVersion())
        <img src="{{ route('profil.avatar', ['v' => $version]) }}" alt="" onerror="this.remove()">
    @endif
</span>
