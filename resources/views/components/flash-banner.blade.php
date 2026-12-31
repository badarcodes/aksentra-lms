@if (session()->has('success'))
    @php($msg = (string) session('success'))
    <div
        wire:key="swal-success-{{ md5($msg . microtime()) }}"
        x-data
        x-init="window.aksentraToast && window.aksentraToast('success', @js($msg))"
        class="sr-only"
        role="status"
    >{{ $msg }}</div>
@endif

@if (session()->has('error'))
    @php($err = (string) session('error'))
    <div
        wire:key="swal-error-{{ md5($err . microtime()) }}"
        x-data
        x-init="window.aksentraToast && window.aksentraToast('error', @js($err))"
        class="sr-only"
        role="alert"
    >{{ $err }}</div>
@endif
