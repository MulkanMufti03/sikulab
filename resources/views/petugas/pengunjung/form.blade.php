{{-- Dipakai create & edit. Variabel: $pengunjung (null saat create), $napi, $action, $method --}}
@php
    $rows = old('napi') ?? ($pengunjung
        ? $pengunjung->napidana->map(fn ($n) => ['id' => $n->id, 'hubungan' => $n->pivot->hubungan])->values()->all()
        : [['id' => '', 'hubungan' => '']]);
    $napiOptions = $napi->map(fn ($n) => ['id' => $n->id, 'label' => $n->nama_lengkap . ' (' . $n->no_registrasi . ')'])->values();
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        Periksa kembali isian:
        <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<form action="{{ $action }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($method !== 'POST') @method($method) @endif

    <div class="row">
        <div class="form-group col-md-6">
            <label>Nama Lengkap (sesuai KTP)</label>
            <input type="text" name="name" class="form-control" required
                   value="{{ old('name', $pengunjung?->user->name) }}">
        </div>
        <div class="form-group col-md-6">
            <label>Email (untuk login)</label>
            <input type="email" name="email" class="form-control" required
                   value="{{ old('email', $pengunjung?->user->email) }}">
        </div>
        <div class="form-group col-md-6">
            <label>NIK</label>
            <input type="text" name="nik" class="form-control" maxlength="16" inputmode="numeric" required
                   value="{{ old('nik', $pengunjung?->nik) }}">
        </div>
        <div class="form-group col-md-6">
            <label>No. HP / WhatsApp</label>
            <input type="text" name="no_hp" class="form-control" placeholder="081234567890" required
                   value="{{ old('no_hp', $pengunjung?->no_hp) }}">
        </div>
        <div class="form-group col-md-6">
            <label>Password{{ $pengunjung ? ' Baru' : '' }}
                <small class="text-muted">(minimal 8 karakter{{ $pengunjung ? ', kosongkan jika tidak diganti' : '' }})</small>
            </label>
            <div class="input-group">
                <input type="password" name="password" id="password" class="form-control"
                       autocomplete="new-password" minlength="8" {{ $pengunjung ? '' : 'required' }}>
                <div class="input-group-append">
                    <button type="button" class="btn btn-outline-secondary" id="toggle-password" title="Tampilkan / sembunyikan">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button type="button" class="btn btn-outline-primary" id="buat-password" title="Buat password acak">
                        <i class="fas fa-random"></i> Buat Acak
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Alamat</label>
        <textarea name="alamat" rows="3" class="form-control">{{ old('alamat', $pengunjung?->alamat) }}</textarea>
    </div>

    <div class="form-group">
        <label>Foto KTP <small class="text-muted">(JPG/PNG, maks 2 MB){{ $pengunjung ? ' - kosongkan jika tidak diganti' : '' }}</small></label>
        <input type="file" name="foto_ktp" id="foto_ktp" class="form-control-file" accept="image/png,image/jpeg"
               {{ $pengunjung ? '' : 'required' }}>
        @if($pengunjung)
            <img src="{{ route('petugas.pengunjung.ktp', $pengunjung->id) }}" class="img-thumbnail mt-2" style="max-height:160px" alt="KTP saat ini">
        @endif
        <img id="preview" class="img-thumbnail mt-2" style="max-height:160px; display:none" alt="Preview KTP">
    </div>

    <hr>
    <label class="font-weight-bold">Narapidana yang Boleh Dikunjungi</label>
    <p class="text-muted small">Pengunjung hanya bisa mendaftar kunjungan ke narapidana yang tercantum di sini.</p>
    <div id="napi-wrapper"></div>
    <button type="button" id="tambah-napi" class="btn btn-outline-primary btn-sm mb-4">
        <i class="fas fa-plus"></i> Tambah Narapidana
    </button>

    <div>
        <button type="submit" class="btn btn-primary">{{ $pengunjung ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
        <a href="{{ route('petugas.pengunjung.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</form>

@push('scripts')
<script>
(function () {
    var napi = @json($napiOptions);
    var rows = @json($rows);
    var wrap = document.getElementById('napi-wrapper');
    var idx = 0;

    function col(cls) { var d = document.createElement('div'); d.className = cls; return d; }

    function addRow(id, hubungan) {
        var i = idx++;
        var row = col('form-row mb-2');

        var sel = document.createElement('select');
        sel.name = 'napi[' + i + '][id]'; sel.className = 'form-control'; sel.required = true;
        var o0 = document.createElement('option'); o0.value = ''; o0.textContent = '-- Pilih narapidana --'; sel.appendChild(o0);
        napi.forEach(function (n) {
            var o = document.createElement('option');
            o.value = n.id; o.textContent = n.label;
            if (String(n.id) === String(id)) o.selected = true;
            sel.appendChild(o);
        });

        var inp = document.createElement('input');
        inp.type = 'text'; inp.name = 'napi[' + i + '][hubungan]'; inp.className = 'form-control';
        inp.placeholder = 'Hubungan (Istri, Anak, Saudara)'; inp.required = true; inp.maxLength = 50;
        inp.value = hubungan || '';

        var btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'btn btn-danger btn-block'; btn.innerHTML = '<i class="fas fa-times"></i>';
        btn.onclick = function () { if (wrap.children.length > 1) row.remove(); };

        var c1 = col('col-md-6'), c2 = col('col-md-4'), c3 = col('col-md-2');
        c1.appendChild(sel); c2.appendChild(inp); c3.appendChild(btn);
        row.appendChild(c1); row.appendChild(c2); row.appendChild(c3);
        wrap.appendChild(row);
    }

    rows.forEach(function (r) { addRow(r.id, r.hubungan); });
    document.getElementById('tambah-napi').onclick = function () { addRow('', ''); };

    // Password: tampil/sembunyi + buat acak
    var pw = document.getElementById('password');
    document.getElementById('toggle-password').onclick = function () {
        pw.type = pw.type === 'password' ? 'text' : 'password';
    };
    document.getElementById('buat-password').onclick = function () {
        var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        var bytes = new Uint32Array(10); crypto.getRandomValues(bytes);
        pw.value = Array.prototype.map.call(bytes, function (b) { return chars[b % chars.length]; }).join('');
        pw.type = 'text';
    };

    document.getElementById('foto_ktp').addEventListener('change', function (e) {
        var f = e.target.files[0], img = document.getElementById('preview');
        if (!f) { img.style.display = 'none'; return; }
        img.src = URL.createObjectURL(f); img.style.display = 'block';
    });
})();
</script>
@endpush