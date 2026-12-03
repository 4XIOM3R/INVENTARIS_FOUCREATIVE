@extends('layouts.app')
@section('title', 'Detail '.$client->company_name)
@section('body')
@php
    $targetMarketPresets = ['BUMN/BUMD', 'Kementerian/Lembaga', 'Perusahaan Swasta Besar', 'LSM Besar/Asing', 'Perwakilan Perusahaan Asing', 'UMKM'];
    $customTargetMarkets = collect($client->target_market ?? [])
        ->reject(fn ($target) => in_array($target, $targetMarketPresets, true))
        ->values();
    $credentialTitles = [
        'system_email' => 'Email Sistem',
        'facebook_fanpage' => 'Facebook / Fanpage',
        'instagram' => 'Instagram',
        'domain_panel' => 'Akses Website',
    ];
    $credentials = $client->credentials->whereIn('platform', array_keys($credentialTitles));
    $moduleTitles = [
        1 => 'Profil & Kontak',
        2 => 'Akun & Password',
    ];
    $moduleProgress = $client->onboarding_module_progress;
@endphp
<div x-data="{tab:'profile',copyToast:false}" class="admin-client-page min-h-screen">
    <nav class="admin-client-nav border-b bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 sm:py-4">
            <a href="{{ route('admin.dashboard') }}" class="glass-btn-secondary inline-flex min-h-11 items-center rounded-xl px-3 py-2 text-sm font-semibold">← Dashboard</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="glass-btn-secondary min-h-11 rounded-xl px-4 py-2 text-sm">Keluar</button></form>
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-3 py-5 sm:px-6 sm:py-8">
        <header class="admin-client-hero mb-6 rounded-xl p-4 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-sm">{{ $client->brand_name ?: 'Belum ada brand' }}</p>
                    <h1 class="break-words text-xl font-semibold sm:text-2xl">{{ $client->company_name }}</h1>
                    <p class="mt-2 text-sm">Progress Form 1–2: {{ $client->completion_percentage }}%</p>
                </div>
                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center lg:justify-end">
                    <form method="POST" action="{{ route('admin.clients.status', $client) }}" class="col-span-2 sm:col-span-1">
                        @csrf @method('PUT')
                        <select name="status" onchange="this.form.submit()" aria-label="Status klien" class="min-h-11 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-zinc-900">
                            <option value="draft" @selected($client->status === 'draft')>Draft</option>
                            <option value="in_progress" @selected($client->status === 'in_progress')>Dalam Proses</option>
                            <option value="ready_to_deploy" @selected($client->status === 'ready_to_deploy')>Siap Deploy</option>
                            <option value="completed" @selected($client->status === 'completed')>Selesai</option>
                        </select>
                    </form>
                    <button type="button" @click="navigator.clipboard.writeText('{{ url('/onboarding/'.$client->onboarding_token) }}');copyToast=true;setTimeout(()=>copyToast=false,2000)" class="glass-btn-secondary min-h-11 rounded-lg px-3 py-2 text-sm sm:px-4"><span x-text="copyToast ? 'Link tersalin ✓' : 'Salin Link Form'">Salin Link Form</span></button>
                    <a href="{{ route('admin.clients.export-pdf', $client) }}" class="glass-btn-secondary inline-flex min-h-11 items-center justify-center rounded-lg px-3 py-2 text-sm sm:px-4">Unduh Ringkasan</a>
                </div>
            </div>
        </header>

        <section class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-bold text-indigo-950">Folder dokumen Google Drive</h2>
                    <p class="mt-1 text-sm text-indigo-900">
                        Status:
                        {{ match($client->drive_provisioning_status) {'ready' => 'Siap', 'pending' => 'Sedang diproses', 'failed' => 'Gagal dibuat', default => 'Belum dibuat'} }}
                    </p>
                    <p class="mt-1 break-all text-xs text-indigo-800">Email akses: {{ $client->drive_access_email ?: 'Belum diisi' }}</p>
                    @if($client->drive_last_error_code)
                        <p class="mt-1 text-xs text-red-700">Kode error: {{ $client->drive_last_error_code }}</p>
                    @endif
                </div>
                @if($client->drive_provisioning_status === 'ready' && $client->drive_folder_url)
                    <a href="{{ $client->drive_folder_url }}" target="_blank" rel="noopener" class="shrink-0 rounded-xl bg-indigo-600 px-4 py-3 text-center font-bold text-white">Buka Folder Drive</a>
                @endif
            </div>
            <p class="mt-3 text-xs text-indigo-800">Dokumen pendukung dan product knowledge dikirim klien langsung ke folder ini, bukan melalui upload portal.</p>
        </section>

        @if($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        @if(session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif

        <nav class="mb-6 grid grid-cols-3 border-b border-zinc-200 sm:flex" aria-label="Navigasi detail klien">
            <button type="button" @click="tab='profile'" :class="tab==='profile'?'border-zinc-900 text-zinc-950':'border-transparent text-zinc-500'" class="min-h-11 border-b-2 px-2 py-2 text-center text-xs font-medium leading-tight sm:px-4 sm:text-sm">Profil & Kontak</button>
            <button type="button" @click="tab='credentials'" :class="tab==='credentials'?'border-zinc-900 text-zinc-950':'border-transparent text-zinc-500'" class="min-h-11 border-b-2 px-2 py-2 text-center text-xs font-medium leading-tight sm:px-4 sm:text-sm">Akun & Password</button>
            <button type="button" @click="tab='reviews'" :class="tab==='reviews'?'border-zinc-900 text-zinc-950':'border-transparent text-zinc-500'" class="min-h-11 border-b-2 px-2 py-2 text-center text-xs font-medium leading-tight sm:px-4 sm:text-sm">Review Form 1–2</button>
        </nav>

        <section x-show="tab==='profile'" class="space-y-6">
            <details open class="glass-panel rounded-2xl bg-white p-4 sm:p-6">
                <summary class="cursor-pointer font-bold">Data profil dan kontak</summary>
                <form method="POST" action="{{ route('admin.clients.update', $client) }}" class="mt-5 grid gap-3 md:grid-cols-2">
                    @csrf @method('PUT')
                    <label class="block min-w-0 text-sm"><span class="mb-1 block font-medium text-zinc-600">Nama perusahaan</span><input name="company_name" required value="{{ $client->company_name }}" class="w-full rounded border px-3 py-2"></label>
                    <label class="block min-w-0 text-sm"><span class="mb-1 block font-medium text-zinc-600">Nama brand</span><input name="brand_name" value="{{ $client->brand_name }}" class="w-full rounded border px-3 py-2"></label>
                    <label class="block min-w-0 text-sm"><span class="mb-1 block font-medium text-zinc-600">Telepon</span><input name="phone" value="{{ $client->phone }}" class="w-full rounded border px-3 py-2"></label>
                    <div class="min-w-0 text-sm">
                        <label for="admin_wa_business_number" class="mb-1 block font-medium text-zinc-600">WhatsApp Business</label>
                        <input id="admin_wa_business_number" name="wa_business_number" value="{{ $client->wa_business_number }}" class="w-full rounded border px-3 py-2">
                        <label class="mt-2 flex items-center gap-2">
                            <input type="hidden" name="wa_active_7_days" value="0">
                            <input type="checkbox" name="wa_active_7_days" value="1" @checked($client->wa_active_7_days)> WhatsApp aktif minimal 7 hari
                        </label>
                    </div>
                    <label class="block min-w-0 text-sm"><span class="mb-1 block font-medium text-zinc-600">Email sistem</span><input type="email" name="system_email" value="{{ $client->system_email }}" class="w-full rounded border px-3 py-2"></label>
                    <label class="block min-w-0 text-sm"><span class="mb-1 block font-medium text-zinc-600">Email Google untuk akses Drive</span><input type="email" name="drive_access_email" value="{{ $client->drive_access_email }}" class="w-full rounded border px-3 py-2"></label>
                    <label class="block min-w-0 text-sm"><span class="mb-1 block font-medium text-zinc-600">Website (opsional)</span><input name="website" value="{{ $client->website }}" placeholder="https://" class="w-full rounded border px-3 py-2"></label>

                    <div class="rounded-xl border p-4 md:col-span-2" x-data="{customTargets:@js($customTargetMarkets),addTarget(){this.customTargets.push('')},removeTarget(index){this.customTargets.splice(index,1)}}">
                        <span class="mb-2 block text-sm font-semibold">Target market</span>
                        <input type="hidden" name="target_market[]" value="">
                        <div class="grid gap-2 sm:flex sm:flex-wrap sm:gap-x-4">
                            @foreach($targetMarketPresets as $market)
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="target_market[]" value="{{ $market }}" @checked(in_array($market, $client->target_market ?? []))> {{ $market }}</label>
                            @endforeach
                        </div>
                        <div class="mt-3 space-y-2">
                            <div class="flex items-center justify-between"><span class="text-sm">Target lainnya</span><button type="button" @click="addTarget()" class="text-sm font-bold text-indigo-700">+ Tambah</button></div>
                            <input type="hidden" name="target_market_custom[]" value="">
                            <template x-for="(target,index) in customTargets" :key="index">
                                <div class="flex gap-2">
                                    <input x-model="customTargets[index]" name="target_market_custom[]" maxlength="100" class="w-full rounded border px-3 py-2" placeholder="Target pelanggan">
                                    <button type="button" @click="removeTarget(index)" class="text-sm text-red-700">Hapus</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <button class="min-h-11 w-full rounded-lg bg-indigo-600 px-4 py-2 font-bold text-white sm:w-fit">Simpan Profil</button>
                </form>
            </details>

            <section class="glass-panel rounded-2xl bg-white p-4 sm:p-6">
                <h2 class="mb-4 font-bold">Ringkasan Perusahaan</h2>
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-slate-500">Brand</dt><dd>{{ $client->brand_name ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">Target market</dt><dd>{{ implode(', ', $client->target_market ?? []) ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">Kontak / WhatsApp</dt><dd>{{ $client->phone ?: '-' }} / {{ $client->wa_business_number ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">Email sistem</dt><dd>{{ $client->system_email ?: '-' }}</dd></div>
                </dl>
            </section>
        </section>

        <section x-show="tab==='credentials'" x-cloak class="glass-panel rounded-2xl bg-white p-4 sm:p-6">
            <h2 class="mb-2 text-xl font-semibold">Akun & Password</h2>
            <p class="mb-5 text-sm text-slate-600">Password terenkripsi. Nilainya hanya diambil admin saat diminta dan tidak dimasukkan ke halaman awal.</p>
            <div class="mb-6 grid gap-4 md:grid-cols-2">
                @forelse($credentials as $credential)
                    <details x-data="{revealed:false,secret:'',loading:false,error:'',async loadSecret(){if(this.secret)return this.secret;this.loading=true;this.error='';try{const response=await fetch('{{ route('admin.clients.credentials.secret', [$client, $credential]) }}',{credentials:'same-origin',headers:{'Accept':'application/json'}});if(!response.ok)throw new Error('Tidak dapat mengambil password.');this.secret=(await response.json()).secret_value;return this.secret}catch(error){this.error=error.message;return null}finally{this.loading=false}},async toggleSecret(){if(this.revealed){this.revealed=false;return}if(await this.loadSecret())this.revealed=true},async copySecret(){const secret=await this.loadSecret();if(secret)await navigator.clipboard.writeText(secret)}}" class="min-w-0 rounded-xl border p-3 sm:p-4">
                        <summary class="cursor-pointer break-words font-bold">{{ $credentialTitles[$credential->platform] }} <span class="text-xs font-normal text-slate-500">{{ $credential->verification_status }}</span></summary>
                        <p class="mt-2 break-all text-sm">{{ $credential->username_or_email ?: 'Username belum diisi' }}</p>
                        <div class="my-2 flex flex-wrap items-center gap-2">
                            <span x-text="revealed ? secret : '••••••••'" class="max-w-full break-all rounded bg-slate-100 px-3 py-2"></span>
                            <button type="button" @click="toggleSecret()" class="glass-btn-secondary min-h-11 rounded-lg px-3 py-2 text-xs" x-text="loading?'Memuat...':(revealed?'Sembunyikan':'Lihat password')"></button>
                            <button type="button" @click="copySecret()" class="glass-btn-secondary min-h-11 rounded-lg px-3 py-2 text-xs">Salin</button>
                            <span x-show="error" x-text="error" class="text-xs text-red-600"></span>
                        </div>
                        <form method="POST" action="{{ route('admin.clients.credentials.update', [$client, $credential]) }}" class="grid gap-2 border-t pt-3">
                            @csrf @method('PUT')
                            <input name="username_or_email" value="{{ $credential->username_or_email }}" placeholder="Username / email" class="rounded border px-3 py-2">
                            <input name="secret_value" type="password" placeholder="Password baru" title="Kosongkan agar password tidak berubah" class="rounded border px-3 py-2">
                            <select name="verification_status" class="rounded border px-3 py-2">
                                @foreach(['SUDAH LENGKAP', 'MASIH PROSES', 'BELUM DITERIMA'] as $status)
                                    <option @selected($credential->verification_status === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                            <button class="min-h-11 w-full rounded-lg bg-indigo-600 px-3 py-2 text-white sm:w-fit">Simpan perubahan</button>
                        </form>
                        <form method="POST" action="{{ route('admin.clients.credentials.destroy', [$client, $credential]) }}" onsubmit="return confirm('Hapus kredensial ini?')" class="mt-2">
                            @csrf @method('DELETE')<button class="text-sm font-bold text-red-600">Hapus akun</button>
                        </form>
                    </details>
                @empty
                    <p class="rounded-xl border border-dashed p-5 text-sm text-slate-500">Belum ada akun yang diisi klien.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('admin.clients.credentials.store', $client) }}" class="grid gap-3 rounded-xl bg-slate-50 p-4 md:grid-cols-2">
                @csrf
                <h3 class="font-bold md:col-span-2">Tambah / buat akun</h3>
                <select name="platform" required class="rounded border px-3 py-2">
                    @foreach($credentialTitles as $platform => $title)<option value="{{ $platform }}">{{ $title }}</option>@endforeach
                </select>
                <input name="username_or_email" placeholder="Username / email" class="rounded border px-3 py-2">
                <input name="secret_value" type="password" placeholder="Password" class="rounded border px-3 py-2">
                <select name="verification_status" class="rounded border px-3 py-2">
                    @foreach(['MASIH PROSES', 'SUDAH LENGKAP', 'BELUM DITERIMA'] as $status)<option>{{ $status }}</option>@endforeach
                </select>
                <button class="min-h-11 w-full rounded-lg bg-indigo-600 px-4 py-2 font-bold text-white sm:w-fit">Simpan Akun</button>
            </form>
        </section>

        <section x-show="tab==='reviews'" x-cloak class="glass-panel rounded-2xl bg-white p-4 sm:p-6">
            <h2 class="mb-2 text-xl font-semibold">Review Form 1–2</h2>
            <p class="mb-5 text-sm text-slate-500">Catatan revisi akan ditampilkan kepada klien pada form terkait.</p>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach($moduleTitles as $module => $title)
                    @php($review = $client->onboardingItems->firstWhere('item_name', 'Portal Modul '.$module.' Review'))
                    <form method="POST" action="{{ route('admin.clients.modules.review', [$client, $module]) }}" class="rounded-xl border p-4">
                        @csrf @method('PUT')
                        <h3 class="mb-3 font-bold">Form {{ $module }} — {{ $title }}</h3>
                        <p class="mb-3 text-sm text-slate-600">Kelengkapan data: {{ $moduleProgress[$module] ? 'Lengkap' : 'Belum lengkap' }}</p>
                        <select name="status" class="mb-3 w-full rounded border px-3 py-2">
                            @foreach(['MASIH PROSES', 'SUDAH LENGKAP', 'BELUM DITERIMA', 'MENYUSUL'] as $status)
                                <option @selected(($review?->status ?? 'MASIH PROSES') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        <textarea name="detail_notes" placeholder="Catatan revisi untuk klien" class="w-full rounded border px-3 py-2">{{ $review?->detail_notes }}</textarea>
                        <button class="mt-3 min-h-11 w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white sm:w-fit">Simpan Review</button>
                    </form>
                @endforeach
            </div>
        </section>

        <section class="mt-10 rounded-xl border border-red-200 bg-red-50/40 p-4 sm:p-5 sm:flex sm:items-center sm:justify-between sm:gap-6">
            <div>
                <h2 class="font-semibold text-red-900">Zona berbahaya</h2>
                <p class="mt-1 text-sm text-red-700">Menghapus klien juga menghapus data terkait dan tidak dapat dibatalkan.</p>
            </div>
            <form method="POST" action="{{ route('admin.clients.destroy', $client) }}" onsubmit="return confirm('Hapus klien {{ addslashes($client->company_name) }} beserta seluruh data terkait? Tindakan ini tidak dapat dibatalkan.')" class="mt-4 sm:mt-0">
                @csrf @method('DELETE')<button class="w-full rounded-lg border border-red-300 bg-white px-4 py-3 sm:w-auto text-sm font-medium text-red-700 hover:bg-red-50">Hapus Klien</button>
            </form>
        </section>
    </main>
</div>
<style>[x-cloak]{display:none!important}</style>
@endsection
