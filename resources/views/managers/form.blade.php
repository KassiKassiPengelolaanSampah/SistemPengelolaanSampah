@extends('layouts.app')
@section('title', 'Data pengelola')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">KELOLA AKSES</span>
            <h1>{{ $manager->exists ? 'Ubah pengelola' : 'Tambah pengelola' }}</h1>
        </div>
    </div>
    <form class="panel form-stack form-panel" method="post"
        action="{{ $manager->exists ? route('managers.update', $manager) : route('managers.store') }}">@csrf
        @if ($manager->exists)
            @method('put')
        @endif
        <label>Nama<input name="name" value="{{ old('name', $manager->name) }}" maxlength="255"
                required></label><label>Email<input type="email" name="email"
                value="{{ old('email', $manager->email) }}" maxlength="255" required></label><label>Kata sandi
            {{ $manager->exists ? '(kosongkan jika tetap)' : '' }}<input type="password" name="password"
                minlength="12" autocomplete="new-password" @required(!$manager->exists)></label><label>Konfirmasi kata
            sandi<input type="password" name="password_confirmation" autocomplete="new-password"></label>
        <fieldset>
            <legend>Penugasan bank sampah</legend>
            @forelse($banks as $bank)
                <label class="checkbox-label"><input type="checkbox" name="bank_ids[]" value="{{ $bank->id }}"
                    @checked(in_array($bank->id, old('bank_ids', $manager->exists ? $manager->banks->modelKeys() : [])))>{{ $bank->code }} · {{ $bank->name }}</label>@empty<p>
                    Tambahkan bank sampah terlebih dahulu.</p>
            @endforelse
        </fieldset>
        <div class="actions"><button class="button" @disabled($banks->isEmpty())>Simpan pengelola</button><a
                class="button button-secondary" href="{{ route('managers.index') }}">Kembali</a></div>
    </form>
@endsection
