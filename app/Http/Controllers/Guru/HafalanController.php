<?php
namespace App\Http\Controllers\Guru;
use App\Http\Controllers\Controller;
use App\Models\Hafalan;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class HafalanController extends Controller
{
    public function index(Request $r){
        $q=Hafalan::with('siswa')->latest();
        if($r->filled('kelas')) $q->whereHas('siswa',fn($x)=>$x->where('kelas',$r->kelas));
        if($r->filled('jenis')) $q->where('jenis_hafalan',$r->jenis);
        $data=$q->paginate(10)->withQueryString();
        $kelas=Siswa::select('kelas')->distinct()->pluck('kelas');
        return view('guru.hafalan.index',compact('data','kelas'));
    }
    private function validationRules(): array {
        return [
            'siswa_id'=>'required|exists:siswas,id',
            'jenis_hafalan'=>'required|in:surat_pendek,doa,hadis',
            'surat'=>'required|string|max:100',
            'ayat_mulai'=>'nullable|integer|min:1',
            'ayat_selesai'=>'nullable|integer|min:1|gte:ayat_mulai',
            'total_ayat'=>'nullable|integer|min:1',
            'status'=>'nullable|in:baru,ulang,lulus',
            'progress'=>'required|integer|min:0|max:100',
            'tanggal'=>'required|date',
            'audio'=>'nullable|file|mimes:mp3,mpga,wav,m4a,mp4,ogg,oga,opus,aac,webm,flac,3gp|max:5120',
            'remove_audio'=>'nullable|boolean',
        ];
    }
    private function validationMessages(): array {
        return [
            'audio.uploaded'=>'File audio gagal diunggah (ukuran file melebihi batas upload server). Maksimal 5MB.',
            'audio.max'=>'Ukuran file audio maksimal 5MB.',
            'audio.mimes'=>'Format audio tidak didukung. Gunakan mp3, wav, m4a, ogg, aac, opus, atau webm.',
            'ayat_selesai.gte'=>'Ayat selesai harus lebih besar atau sama dengan ayat mulai.',
        ];
    }
    private function deleteStoredAudio(?string $path): void {
        if (!$path) return;
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
    public function create(){ return view('guru.hafalan.form',['item'=>new Hafalan(),'action'=>route('guru.hafalan.store'),'method'=>'POST','siswas'=>Siswa::all()]); }
    public function store(Request $r){
        $v=$r->validate($this->validationRules(), $this->validationMessages());
        if($r->filled('ayat_mulai') && $r->filled('ayat_selesai') && $r->filled('total_ayat')){
            $calc=Hafalan::calcProgress((int)$r->ayat_mulai,(int)$r->ayat_selesai,(int)$r->total_ayat);
            if($calc!==null) $v['progress']=$calc;
        }
        $v['status']=$r->input('status','baru');
        unset($v['remove_audio']);
        if($r->hasFile('audio')){
            $stored=$r->file('audio')->store('hafalan','public');
            if(!$stored){
                return back()->withErrors(['audio'=>'Gagal menyimpan file audio ke server.'])->withInput();
            }
            $v['audio']=$stored;
        }
        Hafalan::create($v);
        return redirect()->route('guru.hafalan.index')->with('ok','Hafalan ditambah');
    }
    public function edit(Hafalan $hafalan){ return view('guru.hafalan.form',['item'=>$hafalan,'action'=>route('guru.hafalan.update',$hafalan),'method'=>'PUT','siswas'=>Siswa::all()]); }
    public function update(Request $r, Hafalan $hafalan){
        $v=$r->validate($this->validationRules(), $this->validationMessages());
        if($r->filled('ayat_mulai') && $r->filled('ayat_selesai') && $r->filled('total_ayat')){
            $calc=Hafalan::calcProgress((int)$r->ayat_mulai,(int)$r->ayat_selesai,(int)$r->total_ayat);
            if($calc!==null) $v['progress']=$calc;
        }
        $v['status']=$r->input('status','baru');
        if($r->hasFile('audio')){
            $stored=$r->file('audio')->store('hafalan','public');
            if(!$stored){
                return back()->withErrors(['audio'=>'Gagal menyimpan file audio baru ke server.'])->withInput();
            }
            $this->deleteStoredAudio($hafalan->audio);
            $v['audio']=$stored;
        } elseif($r->boolean('remove_audio')){
            $this->deleteStoredAudio($hafalan->audio);
            $v['audio']=null;
        } else {
            unset($v['audio']);
        }
        unset($v['remove_audio']);
        $hafalan->update($v);
        $hafalan->touch();
        return redirect()->route('guru.hafalan.index')->with('ok','Hafalan diupdate');
    }
    public function destroy(Hafalan $hafalan){
        $this->deleteStoredAudio($hafalan->audio);
        $hafalan->delete();
        return back()->with('ok','Hafalan dihapus');
    }
    public function audio(Hafalan $hafalan){
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'guru'], true)) {
            if (!in_array($user->role, ['ortu', 'siswa'], true) || !$user->siswa_id || (int) $user->siswa_id !== (int) $hafalan->siswa_id) {
                abort(403, 'Akses audio ditolak');
            }
        }
        if (!$hafalan->audio) {
            abort(404, 'Audio tidak ditemukan');
        }
        $disk = null;
        if (Storage::disk('public')->exists($hafalan->audio)) {
            $disk = 'public';
        } elseif (Storage::disk('local')->exists($hafalan->audio)) {
            $disk = 'local';
        }
        if (!$disk) {
            abort(404, 'File audio tidak ditemukan');
        }
        $fullPath = Storage::disk($disk)->path($hafalan->audio);
        $etag = '"' . md5($hafalan->audio . '|' . @filemtime($fullPath) . '|' . @filesize($fullPath)) . '"';
        return response()->file($fullPath, [
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, no-cache, must-revalidate',
            'ETag' => $etag,
        ]);
    }
}
