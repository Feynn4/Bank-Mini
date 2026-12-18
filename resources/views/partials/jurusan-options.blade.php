@foreach(\App\Models\Nasabah::daftarJurusan() as $program => $items)
    <optgroup label="{{ $program }}">
        @if(($withProgram ?? false) && count($items) > 1)
            <option value="prog:{{ $program }}" @selected(($selected ?? '') === 'prog:'.$program)>Semua {{ $program }}</option>
        @endif
        @foreach($items as $j)
            <option value="{{ $j }}" @selected(($selected ?? '') === $j)>{{ $j }}</option>
        @endforeach
    </optgroup>
@endforeach
