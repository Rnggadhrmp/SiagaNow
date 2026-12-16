@php($target = $target ?? '')

<button type="button"
        class="auth-password-toggle"
        data-password-toggle="{{ $target }}"
        aria-controls="{{ $target }}"
        aria-pressed="false"
        aria-label="Tampilkan kata sandi">
    <svg class="auth-eye auth-eye--show" viewBox="0 0 24 24" width="20" height="20" fill="none"
         stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
         aria-hidden="true" focusable="false">
        <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/>
        <circle cx="12" cy="12" r="3"/>
    </svg>
    <svg class="auth-eye auth-eye--hide" viewBox="0 0 24 24" width="20" height="20" fill="none"
         stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
         aria-hidden="true" focusable="false">
        <path d="m3 3 18 18"/>
        <path d="M10.6 6.2A10.9 10.9 0 0 1 12 6c6.4 0 10 6 10 6a18.6 18.6 0 0 1-3.1 3.7"/>
        <path d="M6.4 6.8A18.6 18.6 0 0 0 2 12s3.6 6 10 6a10.9 10.9 0 0 0 4.1-.8"/>
        <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
    </svg>
</button>
