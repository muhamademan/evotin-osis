@extends('admin.layout')
@section('title', $candidate->exists ? 'Ubah Kandidat' : 'Tambah Kandidat')
@section('admin')
<form class="card" method="POST" enctype="multipart/form-data"
      action="{{ $candidate->exists ? route('admin.candidates.update', $candidate) : route('admin.candidates.store') }}">
    @csrf
    @if ($candidate->exists) @method('PUT') @endif
    <h3>{{ $candidate->exists ? 'Ubah Kandidat' : 'Tambah Kandidat' }}</h3>

    <div class="row" style="align-items:start">
        <div style="flex:0 0 110px"><label for="number">No. Urut</label>
            <input class="input" type="number" id="number" name="number" min="1" max="99" required value="{{ old('number', $candidate->number) }}">
            @error('number')<div class="field-err">{{ $message }}</div>@enderror</div>
        <div style="flex:1;min-width:200px"><label for="chair_name">Nama Calon Ketua</label>
            <input class="input" id="chair_name" name="chair_name" maxlength="100" required value="{{ old('chair_name', $candidate->chair_name) }}">
            @error('chair_name')<div class="field-err">{{ $message }}</div>@enderror</div>
        <div style="flex:1;min-width:200px"><label for="vice_name">Nama Calon Wakil</label>
            <input class="input" id="vice_name" name="vice_name" maxlength="100" required value="{{ old('vice_name', $candidate->vice_name) }}">
            @error('vice_name')<div class="field-err">{{ $message }}</div>@enderror</div>
    </div>

    <label for="classes">Kelas (opsional)</label>
    <input class="input" id="classes" name="classes" maxlength="150" placeholder="XI IPA 2 & XI IPS 1" value="{{ old('classes', $candidate->classes) }}">

    <label for="vision">Visi</label>
    <textarea class="input" id="vision" name="vision" maxlength="1000" required>{{ old('vision', $candidate->vision) }}</textarea>
    @error('vision')<div class="field-err">{{ $message }}</div>@enderror

    <label for="missions">Misi (satu per baris)</label>
    <textarea class="input" id="missions" name="missions" maxlength="3000" required style="min-height:130px">{{ old('missions', implode("\n", $candidate->missions ?? [])) }}</textarea>
    @error('missions')<div class="field-err">{{ $message }}</div>@enderror

    <label for="photo">Foto Pasangan (JPG/PNG/WEBP, maks. 3 MB)</label>
    <div class="photo-pick">
        <div class="prev" id="photoPreview">@if ($candidate->photoUrl())<img src="{{ $candidate->photoUrl() }}" alt="">@else Tidak ada @endif</div>
        <div>
            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="input" style="padding:10px">
            @if ($candidate->photoUrl())
                <label style="display:flex;gap:8px;align-items:center;margin-top:10px"><input type="checkbox" name="remove_photo" value="1"> Hapus foto saat ini</label>
            @endif
        </div>
    </div>
    @error('photo')<div class="field-err">{{ $message }}</div>@enderror

    <label>Warna Tema</label>
    <div class="colors">
        @foreach (\App\Models\Candidate::COLORS as $col)
            <label title="{{ $col }}"><input type="radio" name="color" value="{{ $col }}" @checked(old('color', $candidate->color) === $col)><span style="background:{{ $col }}"></span></label>
        @endforeach
    </div>

    <div class="row" style="margin-top:24px">
        <button type="submit" class="btn btn-primary">Simpan Kandidat</button>
        <a class="btn btn-ghost" href="{{ route('admin.candidates.index') }}">Batal</a>
    </div>
</form>
@endsection
