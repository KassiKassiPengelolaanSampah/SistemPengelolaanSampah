@php($photoUrl ??= $bank->photo_path ? route('banks.photo', $bank) : null)
<div class="bank-photo" @if ($preview ?? false) data-bank-photo-preview @endif>
    @if ($photoUrl || ($preview ?? false))
        <img alt="Foto {{ $bank->name ?: 'bank sampah' }}"
            @if ($photoUrl)
                src="{{ $photoUrl }}"
            @else
                hidden
            @endif
            loading="lazy" decoding="async">
    @endif
    <div class="bank-photo-placeholder" @if ($photoUrl) hidden @endif>
        <span class="bank-photo-icon"><x-workspace-icon name="bank" /></span>
        <span>Foto belum tersedia</span>
    </div>
</div>
