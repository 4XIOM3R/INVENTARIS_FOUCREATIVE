@extends('layouts.app')
@section('title','Portal Onboarding')
@section('body')
@php
$targetMarketPresets = ['BUMN/BUMD','Kementerian/Lembaga','Perusahaan Swasta Besar','LSM Besar/Asing','Perwakilan Perusahaan Asing','UMKM'];
$customTargetMarkets = collect($client->target_market ?? [])
    ->reject(fn ($target) => in_array($target, $targetMarketPresets, true))
    ->values();
$steps = [
 ['Profil & Kontak','Ceritakan brand dan identitas usaha, lalu lengkapi kontak perusahaan'],
 ['Akun & Password','Masukkan akses akun yang akan digunakan tim'],
];
@endphp
<div x-data="onboardingWizard()" x-init="init()" class="onboarding-page relative min-h-screen">
  <header class="glass-panel sticky top-0 z-30 border-b border-zinc-200 bg-white/80 backdrop-blur-md">
    <div class="mx-auto max-w-6xl px-4 py-3 sm:py-4">
      <div class="flex items-center justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
          <p class="text-[11px] font-bold uppercase tracking-widest text-indigo-600 sm:text-xs">Isi data dengan mudah</p>
          <h1 class="truncate text-base font-semibold text-zinc-950 sm:text-xl">{{ $client->brand_name ?: $client->company_name }}</h1>
        </div>
        <a href="https://wa.me/6282182851217?text={{ urlencode('Halo Admin, saya membutuhkan bantuan mengisi portal onboarding '.$client->company_name) }}" target="_blank" rel="noopener" aria-label="Bantuan WhatsApp" class="glass-btn-secondary inline-flex min-h-11 shrink-0 items-center rounded-full px-3 py-2 text-sm font-bold sm:px-4">Bantuan<span class="hidden sm:inline">&nbsp;WhatsApp</span></a>
      </div>
      <div class="mt-3 sm:mt-4">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-xs font-medium text-zinc-600"><span x-text="'Langkah '+module+' dari 2'"></span><span class="flex items-center gap-2"><span class="tabular-nums" x-text="progress+'% lengkap'"></span><span class="inline-flex items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-2.5 py-1 text-zinc-700"><span class="h-1.5 w-1.5 rounded-full" :class="saveState==='Tersimpan'?'bg-emerald-500':'bg-amber-500'"></span><span x-text="saveState"></span></span></span></div>
        <div class="h-1.5 overflow-hidden rounded-full bg-zinc-200"><div class="h-1.5 rounded-full bg-zinc-900 transition-all" :style="'width:'+progress+'%'"></div></div>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-6xl px-3 pb-28 pt-4 sm:px-4 sm:py-8">
    @if(in_array($client->status,['ready_to_deploy','completed']))
      <div class="mb-4 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:mb-5 sm:p-5">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">✓</span>
        <div><p class="font-black text-emerald-900">Data sudah dikirim</p><p class="mt-1 text-sm text-emerald-800">Tim admin sedang memeriksa data Anda. Jika perlu revisi, modul terkait akan ditandai dan tim akan menghubungi Anda.</p></div>
      </div>
    @endif
    <section class="mb-4 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 sm:mb-5 sm:p-5">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="font-bold text-indigo-950">Folder dokumen Google Drive</h2>
          <p class="mt-1 text-sm text-indigo-900" x-text="driveStatusMessage"></p>
          @if($client->drive_access_email)
            <p class="mt-1 text-xs text-indigo-800">Akses folder diberikan ke {{ $client->drive_access_email }}.</p>
          @endif
        </div>
        <a x-show="driveProvisioningStatus==='ready'" :href="driveFolderUrl" target="_blank" rel="noopener" class="shrink-0 whitespace-nowrap rounded-xl bg-indigo-600 px-4 py-3 text-center font-bold text-white">Buka folder Drive</a>
        <form x-show="['failed','pending'].includes(driveProvisioningStatus)" method="POST" action="{{ route('onboarding.drive.retry',$client->onboarding_token) }}" class="shrink-0">@csrf<button class="w-full rounded-xl border border-indigo-300 bg-white px-4 py-3 font-bold text-indigo-800 sm:w-auto">Coba buat folder lagi</button></form>
      </div>
      @if($errors->has('drive'))<p class="mt-3 text-sm font-medium text-red-700">{{ $errors->first('drive') }}</p>@endif
    </section>
    <nav class="glass-panel mb-4 grid grid-cols-2 gap-2 rounded-2xl p-2 lg:hidden" aria-label="Langkah onboarding">
      @foreach($steps as $i=>$step)
        <button type="button" @click="go({{ $i+1 }})" :aria-current="module==={{ $i+1 }}?'step':null" :class="module==={{ $i+1 }}?'border-zinc-900 bg-zinc-100':'border-zinc-200 bg-white'" class="flex min-w-0 items-center gap-2 rounded-xl border p-2.5 text-left sm:p-3">
          <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold" :class="completeModules.includes({{ $i+1 }})?'bg-emerald-600 text-white':(module==={{ $i+1 }}?'bg-zinc-900 text-white':'bg-zinc-100 text-zinc-700')" x-text="completeModules.includes({{ $i+1 }})?'✓':'{{ $i+1 }}'">{{ $i+1 }}</span>
          <span class="min-w-0"><span class="block text-xs font-semibold leading-tight text-zinc-900 sm:text-sm">{{ $step[0] }}</span><span class="mt-0.5 block truncate text-[11px] text-zinc-500" x-text="reviewStatus[{{ $i+1 }}] || (completeModules.includes({{ $i+1 }})?'Lengkap':(savedModules.includes({{ $i+1 }})?'Tersimpan':'Belum diisi'))"></span></span>
        </button>
      @endforeach
    </nav>
    <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
      <aside class="hidden lg:block">
        <nav class="sticky top-28 space-y-2 rounded-2xl border border-slate-200 bg-white p-3">
          @foreach($steps as $i=>$step)
          <button type="button" @click="go({{ $i+1 }})" :class="module==={{ $i+1 }}?'border-zinc-900 bg-zinc-50':'border-transparent'" class="flex w-full items-center gap-3 rounded-xl border p-3 text-left">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold" :class="completeModules.includes({{ $i+1 }})?'bg-emerald-600 text-white':(module==={{ $i+1 }}?'bg-zinc-900 text-white':'bg-zinc-100 text-zinc-500')" x-text="completeModules.includes({{ $i+1 }})?'✓':'{{ $i+1 }}'"></span>
            <span><b class="block text-sm">{{ $step[0] }}</b><small class="text-slate-500" x-text="reviewStatus[{{ $i+1 }}] || (completeModules.includes({{ $i+1 }})?'Lengkap':(savedModules.includes({{ $i+1 }})?'Tersimpan':'Belum diisi'))"></small></span>
          </button>
          @endforeach
        </nav>
      </aside>

      <div class="glass-panel min-w-0 rounded-2xl border border-zinc-200 bg-white">
        <div class="border-b px-4 py-4 sm:px-8">
          <p class="text-sm font-bold text-indigo-600" x-text="'Langkah '+module+' dari 2'"></p>
          <h2 class="mt-1 text-xl font-semibold text-slate-900 sm:text-2xl" x-text="titles[module-1]"></h2>
          <p class="mt-2 text-sm text-slate-500" x-text="help[module-1]"></p>
        </div>

        <div class="p-4 sm:p-8">
          @foreach($reviewNotes as $reviewModule=>$review)
            @if($review->status==='BELUM DITERIMA')
              <button type="button" @click="go({{ $reviewModule }})" class="mb-4 block w-full rounded-xl border border-amber-300 bg-amber-50 p-4 text-left">
                <b class="text-amber-900">Modul {{ $reviewModule }} perlu diperbaiki</b>
                <span class="mt-1 block text-sm text-amber-800">{{ $review->detail_notes }}</span>
                <span class="mt-2 block text-xs font-bold text-amber-900">Tekan di sini untuk membuka modul</span>
              </button>
            @elseif($review->status==='MASIH PROSES' && str_starts_with($review->item_name,'Portal Modul'))
              <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">Modul {{ $reviewModule }} sudah diperbarui dan menunggu pemeriksaan admin.</div>
            @endif
          @endforeach
          <section x-show="module===1">
            <form method="POST" data-autosave-url="{{ route('onboarding.autosave',[$client->onboarding_token,1]) }}" action="{{ route('onboarding.profile',$client->onboarding_token) }}" class="space-y-5">@csrf
              <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="field-label">Nama Badan Usaha</label><input name="company_name" value="{{ $client->company_name }}" required class="field" placeholder="Contoh: PT SPORA CIPTA PARAMEDIA"><p class="field-hint">Isi nama resmi sesuai dokumen perusahaan.</p></div>
                <div><label class="field-label">Nama Brand</label><input name="brand_name" value="{{ $client->brand_name }}" class="field" placeholder="Contoh: Spora Comm"><p class="field-hint">Nama yang dikenali publik atau dipakai di kampanye.</p></div>
              </div>
              <fieldset x-data="{customTargets:@js($customTargetMarkets),addTarget(){this.customTargets.push('');this.$nextTick(()=>this.$root.closest('form').dispatchEvent(new Event('input',{bubbles:true})))},removeTarget(index){this.customTargets.splice(index,1);this.$nextTick(()=>this.$root.closest('form').dispatchEvent(new Event('input',{bubbles:true})))}}" class="space-y-4">
                <legend class="field-label">Siapa target pelanggan utama?</legend>
                <div class="grid gap-2 sm:grid-cols-2">@foreach($targetMarketPresets as $target)<label class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3"><input type="checkbox" name="target_market[]" value="{{ $target }}" @checked(in_array($target,$client->target_market ?? [])) class="h-4 w-4"><span>{{ $target }}</span></label>@endforeach</div>
                <div class="rounded-xl border border-zinc-200 bg-zinc-50/60 p-4">
                  <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><div><p class="text-sm font-medium text-zinc-900">Lainnya / Tambah Target Sendiri</p><p class="field-hint">Tambahkan target pelanggan di luar pilihan di atas.</p></div><button type="button" @click="addTarget()" class="glass-btn-secondary rounded-lg px-3 py-2 text-sm font-medium">+ Tambah</button></div>
                  <input type="hidden" name="target_market_custom[]" value="">
                  <div class="space-y-2"><template x-for="(target,index) in customTargets" :key="index"><div class="flex gap-2"><input x-model="customTargets[index]" name="target_market_custom[]" maxlength="100" class="field min-w-0" placeholder="Contoh: Startup teknologi"><button type="button" @click="removeTarget(index)" class="glass-btn-secondary shrink-0 rounded-lg px-3 text-sm text-red-600" aria-label="Hapus target">Hapus</button></div></template></div>
                </div>
              </fieldset>
              <div class="border-t border-zinc-200 pt-5">
                <h3 class="text-lg font-semibold text-slate-900">Kontak</h3>
                <p class="mt-1 text-sm text-slate-500">Masukkan kontak perusahaan yang dapat dihubungi.</p>
              </div>
              <div class="grid gap-4 sm:grid-cols-2"><div><label class="field-label">Nomor Telepon Kantor</label><input name="phone" value="{{ $client->phone }}" class="field" placeholder="Contoh: 021-29912275"><p class="field-hint">Gunakan nomor kantor yang dapat dihubungi.</p></div><div><label class="field-label">Nomor WhatsApp Bisnis</label><input name="wa_business_number" value="{{ $client->wa_business_number }}" class="field" placeholder="Contoh: 0821-7416-2002" required pattern="0[0-9]{9,14}" title="Gunakan nomor dengan awalan 08"><p class="field-hint">Gunakan format 08 tanpa spasi atau tanda hubung.</p></div><label class="sm:col-span-2 flex items-center gap-3 rounded-xl border p-3 sm:p-4"><input type="checkbox" name="wa_active_7_days" value="1" @checked($client->wa_active_7_days) class="h-5 w-5"><span>Nomor WhatsApp sudah aktif selama minimal 7 hari</span></label><div><label class="field-label">Email Utama Sistem</label><input type="email" name="system_email" value="{{ $client->system_email }}" class="field" placeholder="Contoh: spora.comm@gmail.com" required><p class="field-hint">Email yang digunakan untuk login dan menerima OTP.</p></div><div><label class="field-label">Email untuk Akses Google Drive</label><input type="email" name="drive_access_email" value="{{ $client->drive_access_email }}" class="field" placeholder="Email akun Google klien" required><p class="field-hint">Folder dokumen akan dibagikan khusus ke alamat ini.</p></div><div class="sm:col-span-2"><label class="field-label">Alamat Website <span class="font-normal text-zinc-500">(opsional)</span></label><input name="website" value="{{ $client->website }}" class="field" placeholder="Contoh: https://www.spora.co.id"><p class="field-hint">Kosongkan jika belum punya website. Jika ada, tulis lengkap dengan https://.</p></div></div>
              <button type="submit" class="w-full rounded-xl bg-indigo-600 px-5 py-3 font-bold text-white sm:w-auto">Simpan langkah ini</button>
            </form>
          </section>

          <section x-show="module===2">
            <form method="POST" data-autosave-url="{{ route('onboarding.autosave',[$client->onboarding_token,2]) }}" action="{{ route('onboarding.credentials',$client->onboarding_token) }}" class="space-y-5">@csrf
              @php($platforms=['system_email'=>'Email Sistem','facebook_fanpage'=>'Facebook / Fanpage','instagram'=>'Instagram','domain_panel'=>'Akses Website'])
              <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">Password disimpan terenkripsi dan tidak ditampilkan kembali pada halaman ini. Setelah empat akses akun diisi, folder Drive akan dibuat otomatis.</div>
              @foreach($platforms as $platform=>$label)
              @php($credential=$client->credentials->firstWhere('platform',$platform))
              <div class="glass-panel rounded-xl border border-slate-200 p-3 sm:p-4">
                <h3 class="mb-3 font-black">{{ $label }}</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                  <div>
                    <label class="field-label">Nama pengguna / email</label>
                    <input name="credentials[{{ $platform }}][username_or_email]" value="{{ $credential?->username_or_email }}" class="field" placeholder="{{ $platform==='system_email'?'Contoh: spora.comm@gmail.com':($platform==='instagram'?'Contoh: spora.comm':($platform==='domain_panel'?'Contoh: admin@spora.co.id':'Contoh: nama akun Facebook')) }}">
                    <p class="field-hint">Masukkan username atau alamat email login.</p>
                  </div>
                  <div x-data="{show:false}">
                    <label class="field-label">Password / kode akses</label>
                    <div class="flex gap-2">
                      <input :type="show?'text':'password'" name="credentials[{{ $platform }}][secret_value]" class="field min-w-0" placeholder="Ketik password akun">
                      <button type="button" @click="show=!show" class="glass-btn-secondary min-h-11 shrink-0 rounded-lg px-3 text-sm" x-text="show?'Sembunyi':'Lihat'"></button>
                    </div>
                    <p class="field-hint">Password tetap tersimpan terenkripsi dan tidak ditampilkan kembali.</p>
                  </div>
                </div>
              </div>
              @endforeach
              <button type="submit" class="w-full rounded-xl bg-indigo-600 px-5 py-3 font-bold text-white sm:w-auto">Simpan langkah ini</button>
            </form>
          </section>

        </div>

        <div class="hidden items-center justify-between border-t px-4 py-4 sm:flex sm:px-8">
          <button type="button" x-show="module>1" @click="go(module-1)" class="rounded-xl border px-4 py-3 font-bold text-slate-600">← Sebelumnya</button>
          <button type="button" x-show="module<2" @click="go(module+1)" class="ml-auto rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 font-bold text-indigo-700">Lanjut →</button>
        </div>
      </div>
    </div>
  </main>
  <nav class="glass-panel fixed inset-x-3 z-40 flex items-center justify-between gap-2 rounded-2xl border bg-white p-2 sm:hidden" style="bottom:max(.75rem,env(safe-area-inset-bottom))">
    <button type="button" x-show="module>1" @click="go(module-1)" class="rounded-xl px-4 py-3 font-bold text-slate-600">← Kembali</button>
    <span class="px-2 text-xs font-bold text-slate-400" x-text="'Langkah '+module+' dari 2'"></span>
    <button type="button" x-show="module<2" @click="go(module+1)" class="ml-auto rounded-xl bg-indigo-600 px-4 py-3 font-bold text-white">Lanjut →</button>
  </nav>
</div>

<template id="wizard-buttons-template"></template>
<style>[x-cloak]{display:none!important}</style>
<script>
function onboardingWizard(){
  return {
    module:1,
    storageKey:@js('spora_onboarding_step_'.$client->onboarding_token),
    progress:@js($progressPercent),
    driveProvisioningStatus:@js($client->drive_provisioning_status ?: 'incomplete'),
    driveFolderUrl:@js($client->drive_folder_url),
    get driveStatusMessage(){
      return {
        ready:'Folder sudah siap. Unggah semua dokumen produk dan pendukung langsung ke folder ini.',
        pending:'Permintaan pembuatan folder sedang diproses.',
        failed:'Folder belum berhasil dibuat. Periksa email Google Anda dan coba kembali.',
        incomplete:'Lengkapi Form 1–2 untuk membuat folder dokumen secara otomatis.'
      }[this.driveProvisioningStatus] || 'Status folder Drive belum tersedia.';
    },
    completeModules:@js(collect($moduleProgress)->filter()->keys()->values()),
    savedModules:@js(collect($moduleSaved)->filter()->keys()->values()),
    reviewStatus:@js($reviewNotes->mapWithKeys(fn($review,$module)=>[$module=>$review->status==='BELUM DITERIMA'?'Perlu revisi':($review->status==='MASIH PROSES'?'Menunggu pemeriksaan':null)])),
    saveState:'Tersimpan',
    titles:@js(array_column($steps,0)),
    help:@js(array_column($steps,1)),
    init(){
      const last=Number(localStorage.getItem(this.storageKey));
      this.module=Number.isInteger(last)&&last>=1&&last<=2?last:1;
      window.portalWizard=this;
    },
    async go(step){
      const active=document.querySelector('[data-autosave-url$="/autosave/'+this.module+'"]');
      if(active && active.dataset.dirty==='1'){
        const ok=await window.autosaveForm(active);
        if(!ok)return;
      }
      this.module=step;
      localStorage.setItem(this.storageKey,step);
      window.scrollTo({top:0,behavior:'smooth'});
    },
    onSaved(data){
      this.progress=data.progress;
      this.completeModules=Object.entries(data.moduleProgress).filter(([,done])=>done).map(([key])=>Number(key));
      this.savedModules=Object.entries(data.moduleSaved).filter(([,saved])=>saved).map(([key])=>Number(key));
      this.driveProvisioningStatus=data.driveProvisioningStatus;
      this.driveFolderUrl=data.driveFolderUrl;
      this.reviewStatus[data.module]=this.reviewStatus[data.module]==='Perlu revisi'?'Menunggu pemeriksaan':null;
      this.saveState='Tersimpan';
    }
  }
}
async function autosaveForm(form){
  if(form.dataset.dirty!=='1')return true;
  if(form.autosavePromise){
    const saved=await form.autosavePromise;
    if(!saved)return false;
    return form.dataset.dirty==='1'?autosaveForm(form):true;
  }
  const state=window.portalWizard;
  const version=form.dataset.autosaveVersion||'0';
  if(state)state.saveState='Menyimpan...';
  form.autosavePromise=(async()=>{
    try{
      const response=await fetch(form.dataset.autosaveUrl,{
        method:'POST',
        body:new FormData(form),
        credentials:'same-origin',
        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
      });
      const result=await response.json();
      if(!response.ok)throw new Error(Object.values(result.errors||{}).flat()[0]||'Periksa kembali isian formulir.');
      if(form.dataset.autosaveVersion===version)form.dataset.dirty='0';
      if(state)state.onSaved(result);
      return true;
    }catch(error){
      if(state)state.saveState='Belum tersimpan: '+error.message;
      return false;
    }
  })();
  const saved=await form.autosavePromise;
  form.autosavePromise=null;
  if(saved && form.dataset.dirty==='1')return autosaveForm(form);
  return saved;
}
function installAutosave(){
  if(window.portalAutosaveInstalled)return;
  window.portalAutosaveInstalled=true;
  document.querySelectorAll('form[data-autosave-url]').forEach(form=>{
    let timer;
    const schedule=()=>{
      form.dataset.dirty='1';
      form.dataset.autosaveVersion=String(Number(form.dataset.autosaveVersion||0)+1);
      clearTimeout(timer);
      timer=setTimeout(()=>window.autosaveForm(form),900);
    };
    form.addEventListener('input',schedule);
    form.addEventListener('change',schedule);
    form.addEventListener('focusout',()=>{if(form.dataset.dirty==='1'){clearTimeout(timer);timer=setTimeout(()=>window.autosaveForm(form),150)}});
    form.addEventListener('submit',()=>clearTimeout(timer));
  });
}
window.autosaveForm=autosaveForm;
window.addEventListener('load',installAutosave,{once:true});
</script>
@endsection
