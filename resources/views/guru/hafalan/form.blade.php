@extends('layouts.guru')
@section('content')
<h4 class="fw-semibold mb-3" style="font-family:'Poppins',sans-serif;">{{ $item->exists ? 'Edit' : 'Tambah' }} Hafalan</h4>
<div class="card"><div class="card-body p-4">
<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
@csrf @if($method!=='POST') @method($method) @endif
<div class="mb-3"><label class="form-label fw-medium">Siswa <span class="text-danger">*</span></label><select name="siswa_id" class="form-select" required><option value="">- Pilih Siswa -</option>@foreach($siswas as $s)<option value="{{ $s->id }}" @selected(old('siswa_id',$item->siswa_id)==$s->id)>{{ $s->nama_lengkap }} ({{ $s->kelas }})</option>@endforeach</select></div>
<div class="mb-3"><label class="form-label fw-medium">Jenis Hafalan <span class="text-danger">*</span></label><select name="jenis_hafalan" class="form-select" required><option value="surat_pendek" @selected(old('jenis_hafalan',$item->jenis_hafalan)=='surat_pendek')>Surat Pendek</option><option value="doa" @selected(old('jenis_hafalan',$item->jenis_hafalan)=='doa')>Doa</option><option value="hadis" @selected(old('jenis_hafalan',$item->jenis_hafalan)=='hadis')>Hadis</option></select></div>
<div class="mb-3"><label class="form-label fw-medium">Surat / Judul <span class="text-danger">*</span></label><input name="surat" value="{{ old('surat',$item->surat) }}" class="form-control" placeholder="Contoh: An-Nas" required></div>
<div class="row g-3">
<div class="col-md-4 mb-3"><label class="form-label fw-medium">Ayat Mulai</label><input id="ayat_mulai" name="ayat_mulai" type="number" min="1" value="{{ old('ayat_mulai',$item->ayat_mulai) }}" class="form-control" placeholder="1"></div>
<div class="col-md-4 mb-3"><label class="form-label fw-medium">Ayat Selesai</label><input id="ayat_selesai" name="ayat_selesai" type="number" min="1" value="{{ old('ayat_selesai',$item->ayat_selesai) }}" class="form-control" placeholder="3"></div>
<div class="col-md-4 mb-3"><label class="form-label fw-medium">Total Ayat</label><input id="total_ayat" name="total_ayat" type="number" min="1" value="{{ old('total_ayat',$item->total_ayat) }}" class="form-control" placeholder="6"></div>
</div>
<div class="row g-3">
<div class="col-md-6 mb-3"><label class="form-label fw-medium">Progress (0-100) <span class="text-danger">*</span></label><input id="progress" name="progress" type="number" min="0" max="100" value="{{ old('progress',$item->progress ?? 0) }}" class="form-control" placeholder="0" required><small class="text-muted">Auto-calculate dari ayat jika terisi</small></div>
<div class="col-md-6 mb-3"><label class="form-label fw-medium">Status</label><select name="status" class="form-select"><option value="baru" @selected(old('status',$item->status ?? 'baru')=='baru')>Baru</option><option value="ulang" @selected(old('status',$item->status)=='ulang')>Ulang</option><option value="lulus" @selected(old('status',$item->status)=='lulus')>Lulus</option></select></div>
</div>
<div class="mb-3"><label class="form-label fw-medium">Tanggal <span class="text-danger">*</span></label><input name="tanggal" type="date" value="{{ old('tanggal', $item->tanggal ? \Illuminate\Support\Carbon::parse($item->tanggal)->format('Y-m-d') : date('Y-m-d')) }}" class="form-control" required></div>
<div class="mb-3">
<label for="audio_input" class="form-label fw-medium">Audio (opsional)</label>
<input id="audio_input" name="audio" type="file" class="form-control @error('audio') is-invalid @enderror" accept=".mp3,.wav,.m4a,.ogg,.aac,audio/*">
@error('audio')<div class="invalid-feedback">{{ $message }}</div>@enderror
<small class="text-muted d-block mt-1">Format mp3, wav, m4a, ogg, atau aac (maks. 5MB)</small>
<div id="audio_preview_wrap" class="mt-2 p-2 bg-light border rounded d-none">
<div class="small fw-medium text-success mb-1"><i class="bi bi-music-note-beamed me-1" aria-hidden="true"></i>Preview audio dipilih</div>
<audio id="audio_preview" controls class="w-100" style="height:36px;"></audio>
</div>
@if($item->exists && $item->audio)
<div id="audio_existing_wrap" class="mt-2 p-2 bg-light border rounded">
<div class="small text-muted mb-1"><i class="bi bi-volume-up me-1" aria-hidden="true"></i>Audio tersimpan (upload file baru akan mengganti audio ini)</div>
<audio id="audio_existing" controls preload="metadata" class="w-100" style="height:36px;" src="{{ route('hafalan.audio', $item) }}"></audio>
</div>
@endif
</div>
<div class="d-flex gap-2 mt-4"><button class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Simpan</button><button type="reset" class="btn btn-light border">Reset</button><a href="{{ route('guru.hafalan.index') }}" class="btn btn-outline-secondary ms-auto">Kembali</a></div>
</form>
</div></div>
<script>
(function(){
  const a=document.getElementById('ayat_mulai'), b=document.getElementById('ayat_selesai'), t=document.getElementById('total_ayat'), p=document.getElementById('progress');
  function calc(){ const av=parseInt(a.value), bv=parseInt(b.value), tv=parseInt(t.value); if(av&&bv&&tv&&tv>0&&bv>=av){ const n=bv-av+1; p.value=Math.min(100, Math.round(n/tv*100)); } }
  [a,b,t].forEach(el=>el&&el.addEventListener('input',calc));

  const input=document.getElementById('audio_input'), wrap=document.getElementById('audio_preview_wrap'), player=document.getElementById('audio_preview'), existing=document.getElementById('audio_existing');
  let objectUrl=null;
  function clearPreview(){
    if(player){ player.pause(); player.removeAttribute('src'); player.load(); }
    if(objectUrl){ URL.revokeObjectURL(objectUrl); objectUrl=null; }
    if(wrap) wrap.classList.add('d-none');
  }
  if(input&&wrap&&player){
    input.addEventListener('change',function(){
      clearPreview();
      const file=input.files&&input.files[0];
      if(file){
        if(existing) existing.pause();
        objectUrl=URL.createObjectURL(file);
        player.src=objectUrl;
        wrap.classList.remove('d-none');
      }
    });
    if(input.form){
      input.form.addEventListener('reset',function(){ setTimeout(clearPreview,0); });
    }
  }
})();
</script>
@endsection
