@if (auth()->user()->role !== 'pengelola')
    <label @class(['bank-filter' => $compact ?? false])>
        <span @class(['sr-only' => $compact ?? false])>{{ $bankFilterLabel ?? 'Bank penerima' }}</span>
        <select name="bank_id">
            <option value="">Semua bank</option>
            @foreach ($banks as $bank)
                <option value="{{ $bank->id }}" @selected(request('bank_id') == $bank->id)>{{ $bank->name }}</option>
            @endforeach
        </select>
    </label>
@endif
