@php
    $badge = match($status) {
        'menunggu'  => 'badge-warning',
        'disetujui' => 'badge-success',
        'ditolak'   => 'badge-danger',
        'selesai'   => 'badge-info',
        default     => 'badge-light',
    };
@endphp
<span class="badge {{ $badge }}">{{ ucfirst($status) }}</span>