@extends('layouts.guru')
@section('content')
<h4 class="fw-semibold mb-3" style="font-family:'Poppins',sans-serif;">{{ $item->exists ? 'Edit' : 'Tambah' }} Hafalan</h4>
<div class="card"><div class="card-body p-4">
@if($errors->any())
<div class="alert alert-danger py-2 mb-3">
<ul class="mb-0 ps-3 small">
@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
</ul>
</div>
@endif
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
@php $hasExistingAudio = $item->exists && !empty($item->audio); @endphp
<div class="mb-3">
<label for="audio_input" class="form-label fw-medium">Audio (opsional)</label>
<input type="hidden" id="remove_audio" name="remove_audio" value="{{ old('remove_audio', '0') }}">
<input id="audio_input" name="audio" type="file" class="form-control @error('audio') is-invalid @enderror {{ $hasExistingAudio ? 'd-none' : '' }}" accept=".mp3,.wav,.m4a,.ogg,.aac,.opus,.webm,audio/*">
@if(!$hasExistingAudio)
<small class="text-muted d-block mt-1">Format mp3, wav, m4a, ogg, aac, atau opus (maks. 5MB)</small>
@endif

@if($hasExistingAudio)
<div id="audio_existing_wrap" class="p-3 bg-light border rounded {{ old('remove_audio') == '1' ? 'd-none' : '' }}">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
<span class="small fw-medium text-dark"><i class="bi bi-volume-up me-1 text-success" aria-hidden="true"></i>Audio Tersimpan</span>
<div class="d-flex flex-wrap gap-2">
<button type="button" id="btn_replace_audio" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Replace Audio</button>
<button type="button" id="btn_remove_audio" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus Audio</button>
</div>
</div>
<audio id="audio_existing" controls preload="metadata" class="w-100" style="height:36px;" src="{{ $item->audioUrl() }}"></audio>
<small class="text-muted d-block mt-1">Format pengganti: mp3, wav, m4a, ogg, aac, atau opus (maks. 5MB)</small>
</div>

<div id="audio_removed_wrap" class="p-3 bg-warning-subtle border border-warning rounded {{ old('remove_audio') == '1' ? '' : 'd-none' }}">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
<span class="small text-dark"><i class="bi bi-exclamation-triangle-fill text-warning me-1" aria-hidden="true"></i>Audio akan dihapus saat Anda klik <strong>Simpan</strong>.</span>
<div class="d-flex flex-wrap gap-2">
<button type="button" id="btn_replace_from_removed" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Replace Audio</button>
<button type="button" id="btn_undo_remove" class="btn btn-sm btn-outline-secondary">Batal Hapus</button>
</div>
</div>
</div>
@endif

<div id="audio_preview_wrap" class="{{ $hasExistingAudio ? '' : 'mt-2 ' }}p-3 bg-success-subtle border border-success-subtle rounded d-none">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
<span class="small fw-medium text-success-emphasis">
<i class="bi bi-music-note-beamed me-1" aria-hidden="true"></i>{{ $hasExistingAudio ? 'Audio Pengganti:' : 'Preview Audio:' }}
<span id="audio_preview_name" class="fw-normal"></span>
</span>
<div class="d-flex flex-wrap gap-2">
@if($hasExistingAudio)
<button type="button" id="btn_change_file" class="btn btn-sm btn-outline-primary"><i class="bi bi-folder2-open me-1" aria-hidden="true"></i>Pilih File Lain</button>
@endif
<button type="button" id="btn_cancel_preview" class="btn btn-sm btn-outline-secondary">{{ $hasExistingAudio ? 'Batal Replace' : 'Hapus Pilihan' }}</button>
</div>
</div>
<audio id="audio_preview" controls class="w-100" style="height:36px;"></audio>
<small class="text-muted d-block mt-1">Klik <strong>Simpan</strong> di bawah untuk menerapkan perubahan audio.</small>
</div>

<div id="audio_client_error" class="text-danger small mt-1 d-none"></div>
@error('audio')<div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $message }}</div>@enderror
</div>
<div class="d-flex gap-2 mt-4"><button class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Simpan</button><button type="reset" class="btn btn-light border">Reset</button><a href="{{ route('guru.hafalan.index') }}" class="btn btn-outline-secondary ms-auto">Kembali</a></div>
</form>
</div></div>
<script>
(function(){
  const a=document.getElementById('ayat_mulai'), b=document.getElementById('ayat_selesai'), t=document.getElementById('total_ayat'), p=document.getElementById('progress');
  function calc(){ const av=parseInt(a.value), bv=parseInt(b.value), tv=parseInt(t.value); if(av&&bv&&tv&&tv>0&&bv>=av){ const n=bv-av+1; p.value=Math.min(100, Math.round(n/tv*100)); } }
  [a,b,t].forEach(el=>el&&el.addEventListener('input',calc));

  const hasExisting={{ $hasExistingAudio ? 'true' : 'false' }};
  const MAX_BYTES=5*1024*1024;
  const input=document.getElementById('audio_input');
  const removeInput=document.getElementById('remove_audio');
  const existingWrap=document.getElementById('audio_existing_wrap');
  const existingAudio=document.getElementById('audio_existing');
  const removedWrap=document.getElementById('audio_removed_wrap');
  const previewWrap=document.getElementById('audio_preview_wrap');
  const previewAudio=document.getElementById('audio_preview');
  const previewName=document.getElementById('audio_preview_name');
  const clientErr=document.getElementById('audio_client_error');
  let objectUrl=null;

  function stopAudio(el){
    if(!el) return;
    el.pause();
    try{ el.currentTime=0; }catch(e){}
  }
  function revokeUrl(){
    if(objectUrl){ URL.revokeObjectURL(objectUrl); objectUrl=null; }
  }
  function clearPreviewAudio(){
    stopAudio(previewAudio);
    if(previewAudio){ previewAudio.removeAttribute('src'); previewAudio.load(); }
    revokeUrl();
  }
  function hideError(){
    if(clientErr){ clientErr.textContent=''; clientErr.classList.add('d-none'); }
  }
  function showError(msg){
    if(clientErr){ clientErr.textContent=msg; clientErr.classList.remove('d-none'); }
  }
  function setState(mode, file){
    if(mode==='preview' && file){
      if(removeInput) removeInput.value='0';
      stopAudio(existingAudio);
      clearPreviewAudio();
      objectUrl=URL.createObjectURL(file);
      previewAudio.src=objectUrl;
      if(previewName) previewName.textContent=file.name+' ('+(file.size/(1024*1024)).toFixed(2)+' MB)';
      if(existingWrap) existingWrap.classList.add('d-none');
      if(removedWrap) removedWrap.classList.add('d-none');
      if(previewWrap) previewWrap.classList.remove('d-none');
    } else if(mode==='removed' && hasExisting){
      if(input) input.value='';
      if(removeInput) removeInput.value='1';
      stopAudio(existingAudio);
      clearPreviewAudio();
      if(existingWrap) existingWrap.classList.add('d-none');
      if(previewWrap) previewWrap.classList.add('d-none');
      if(removedWrap) removedWrap.classList.remove('d-none');
    } else if(mode==='existing' && hasExisting){
      if(removeInput) removeInput.value='0';
      clearPreviewAudio();
      if(previewWrap) previewWrap.classList.add('d-none');
      if(removedWrap) removedWrap.classList.add('d-none');
      if(existingWrap) existingWrap.classList.remove('d-none');
    } else {
      if(removeInput) removeInput.value='0';
      clearPreviewAudio();
      if(previewWrap) previewWrap.classList.add('d-none');
    }
  }

  if(input){
    input.addEventListener('change',function(){
      hideError();
      const file=input.files&&input.files[0];
      if(!file){
        if(hasExisting){
          setState(removeInput&&removeInput.value==='1' ? 'removed' : 'existing');
        } else {
          setState('empty');
        }
        return;
      }
      if(file.size>MAX_BYTES){
        input.value='';
        showError('Ukuran file "'+file.name+'" melebihi batas maksimal 5MB.');
        if(hasExisting){
          setState(removeInput&&removeInput.value==='1' ? 'removed' : 'existing');
        } else {
          setState('empty');
        }
        return;
      }
      setState('preview',file);
    });

    ['btn_replace_audio','btn_replace_from_removed','btn_change_file'].forEach(function(id){
      const btn=document.getElementById(id);
      if(btn) btn.addEventListener('click',function(){ input.click(); });
    });

    const btnRemove=document.getElementById('btn_remove_audio');
    if(btnRemove) btnRemove.addEventListener('click',function(){ hideError(); setState('removed'); });

    const btnUndo=document.getElementById('btn_undo_remove');
    if(btnUndo) btnUndo.addEventListener('click',function(){ hideError(); setState('existing'); });

    const btnCancel=document.getElementById('btn_cancel_preview');
    if(btnCancel) btnCancel.addEventListener('click',function(){
      hideError();
      input.value='';
      setState(hasExisting ? 'existing' : 'empty');
    });

    if(input.form){
      input.form.addEventListener('reset',function(){
        setTimeout(function(){
          hideError();
          input.value='';
          setState(hasExisting ? 'existing' : 'empty');
        },0);
      });
    }
  }
})();
</script>
@endsection
