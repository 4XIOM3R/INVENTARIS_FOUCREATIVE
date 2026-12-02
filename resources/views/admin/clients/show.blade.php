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
        1 => 'Profil Produk & Perusahaan',
        2 => 'Legalitas',
        3 => 'Kontak & Akun Sosial',
        4 => 'Akun & Password',
    ];
    $moduleProgress = $client->onboarding_module_progress;
@endphp
<div x-data="{tab:'profile',copyToast:false}" class="admin-client-page min-h-screen">
    <nav class="admin-client-nav border-b bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6">
            <a href="{{ route('admin.dashboard') }}" class="glass-btn-secondary rounded-xl px-3 py-2 font-bold">← Dashboard</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="glass-btn-secondary min-h-11 rounded-xl px-4 py-2 text-sm">Keluar</button></form>
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
        <header class="admin-client-hero mb-6 rounded-xl p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-sm">{{ $client->brand_name ?: 'Belum ada brand' }}</p>
                    <h1 class="break-words text-2xl font-semibold">{{ $client->company_name }}</h1>
                    <p class="mt-2 text-sm">Progress Form 1–4: {{ $client->completion_percentage }}%</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.clients.status', $client) }}">
                        @csrf @method('PUT')
                        <select name="status" onchange="this.form.submit()" aria-label="Status klien" class="min-h-11 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-zinc-900">
                            <option value="draft" @selected($client->status === 'draft')>Draft</option>
                            <option value="in_progress" @selected($client->status === 'in_progress')>Dalam Proses</option>
                            <option value="ready_to_deploy" @selected($client->status === 'ready_to_deploy')>Siap Deploy</option>
                            <option value="completed" @selected($client->status === 'completed')>Selesai</option>
                        </select>
                    </form>
                    <button type="button" @click="navigator.clipboard.writeText('{{ url('/onboarding/'.$client->onboarding_token) }}');copyToast=true;setTimeout(()=>copyToast=false,2000)" class="glass-btn-secondary min-h-11 rounded-lg px-4 py-2">Salin Link Form</button>
                    <span x-show="copyToast" x-cloak class="text-xs text-emerald-700">Link tersalin</span>
                    <a href="{{ route('admin.clients.export-pdf', $client) }}" class="glass-btn-secondary inline-flex min-h-11 items-center rounded-lg px-4 py-2">Unduh Ringkasan</a>
                </div>
            </div>
        </header>

        <section class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50 p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-bold text-indigo-950">Folder dokumen Google Drive</h2>
                    <p class="mt-1 text-sm text-indigo-900">
                        Status:
                        {{ match($client->drive_provisioning_status) {'ready' => 'Siap', 'pending' => 'Sedang diproses', 'failed' => 'Gagal dibuat', default => 'Belum dibuat'} }}
                    </p>
                    <p class="mt-1 text-xs text-indigo-800">Email akses: {{ $client->drive_access_email ?: 'Belum diisi' }}</p>
                    @if($client->drive_last_error_code)
                        <p class="mt-1 text-xs text-red-700">Kode error: {{ $client->drive_last_error_code }}</p>
                    @endif
                </div>
                @if($client->drive_provisioning_status === 'ready' && $client->drive_folder_url)
                    <a href="{{ $client->drive_folder_url }}" target="_blank" rel="noopener" class="rounded-xl bg-indigo-600 px-4 py-3 text-center font-bold text-white">Buka Folder Drive</a>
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

        <nav class="mb-6 flex overflow-x-auto border-b border-zinc-200" aria-label="Navigasi detail klien">
            <button type="button" @click="tab='profile'" :class="tab==='profile'?'border-zinc-900 text-zinc-950':'border-transparent text-zinc-500'" class="min-h-11 shrink-0 border-b-2 px-4 py-2 text-sm font-medium">Profil & Legalitas</button>
            <button type="button" @click="tab='credentials'" :class="tab==='credentials'?'border-zinc-900 text-zinc-950':'border-transparent text-zinc-500'" class="min-h-11 shrink-0 border-b-2 px-4 py-2 text-sm font-medium">Akun & Password</button>
            <button type="button" @click="tab='reviews'" :class="tab==='reviews'?'border-zinc-900 text-zinc-950':'border-transparent text-zinc-500'" class="min-h-11 shrink-0 border-b-2 px-4 py-2 text-sm font-medium">Review Form 1–4</button>
        </nav>

        <section x-show="tab==='profile'" class="space-y-6">
            <details open class="glass-panel rounded-2xl bg-white p-5 sm:p-6">
                <summary class="cursor-pointer font-bold">Data profil, legalitas, kontak, dan akun sosial</summary>
                <form method="POST" action="{{ route('admin.clients.update', $client) }}" class="mt-5 grid gap-3 md:grid-cols-2">
                    @csrf @method('PUT')
                    <input name="company_name" required value="{{ $client->company_name }}" placeholder="Nama perusahaan" class="rounded border px-3 py-2">
                    <input name="brand_name" value="{{ $client->brand_name }}" placeholder="Nama brand" class="rounded border px-3 py-2">
                    <input name="established_year" value="{{ $client->established_year }}" placeholder="Tahun berdiri" class="rounded border px-3 py-2">
                    <input name="investment_status" value="{{ $client->investment_status }}" placeholder="Status usaha" class="rounded border px-3 py-2">
                    <textarea name="company_history" placeholder="Sejarah perusahaan" class="rounded border px-3 py-2 md:col-span-2">{{ $client->company_history }}</textarea>
                    <textarea name="positioning_statement" placeholder="Positioning" class="rounded border px-3 py-2 md:col-span-2">{{ $client->positioning_statement }}</textarea>
                    <input name="nib" value="{{ $client->nib }}" placeholder="NIB" class="rounded border px-3 py-2">
                    <input name="npwp" value="{{ $client->npwp }}" placeholder="NPWP" class="rounded border px-3 py-2">
                    <input type="date" name="nib_issued_date" value="{{ optional($client->nib_issued_date)->format('Y-m-d') }}" class="rounded border px-3 py-2">
                    <input type="date" name="nib_updated_date" value="{{ optional($client->nib_updated_date)->format('Y-m-d') }}" class="rounded border px-3 py-2">
                    <textarea name="office_address" placeholder="Alamat kantor sesuai NIB" class="rounded border px-3 py-2 md:col-span-2">{{ $client->office_address }}</textarea>
                    <textarea name="workshop_address" placeholder="Alamat workshop" class="rounded border px-3 py-2 md:col-span-2">{{ $client->workshop_address }}</textarea>
                    <input name="phone" value="{{ $client->phone }}" placeholder="Telepon" class="rounded border px-3 py-2">
                    <input name="wa_business_number" value="{{ $client->wa_business_number }}" placeholder="WhatsApp Business" class="rounded border px-3 py-2">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="hidden" name="wa_active_7_days" value="0">
                        <input type="checkbox" name="wa_active_7_days" value="1" @checked($client->wa_active_7_days)> WhatsApp aktif minimal 7 hari
                    </label>
                    <input type="email" name="system_email" value="{{ $client->system_email }}" placeholder="Email sistem" class="rounded border px-3 py-2">
                    <input type="email" name="nib_email" value="{{ $client->nib_email }}" placeholder="Email NIB" class="rounded border px-3 py-2">
                    <input type="email" name="drive_access_email" value="{{ $client->drive_access_email }}" placeholder="Email Google untuk akses Drive" class="rounded border px-3 py-2">
                    <input name="website" value="{{ $client->website }}" placeholder="Website" class="rounded border px-3 py-2">

                    <div class="rounded-xl border p-4 md:col-span-2" x-data="{customTargets:@js($customTargetMarkets),addTarget(){this.customTargets.push('')},removeTarget(index){this.customTargets.splice(index,1)}}">
                        <span class="mb-2 block text-sm font-semibold">Target market</span>
                        <input type="hidden" name="target_market[]" value="">
                        <div class="flex flex-wrap gap-3">
                            @foreach($targetMarketPresets as $market)
                                <label class="text-sm"><input type="checkbox" name="target_market[]" value="{{ $market }}" @checked(in_array($market, $client->target_market ?? []))> {{ $market }}</label>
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

                    <div class="grid gap-2 sm:grid-cols-3 md:col-span-2">
                        <input name="social_media[instagram]" value="{{ $client->social_media['instagram'] ?? '' }}" placeholder="Instagram" class="rounded border px-3 py-2">
                        <input name="social_media[linkedin]" value="{{ $client->social_media['linkedin'] ?? '' }}" placeholder="LinkedIn" class="rounded border px-3 py-2">
                        <input name="social_media[facebook]" value="{{ $client->social_media['facebook'] ?? '' }}" placeholder="Facebook Fanpage" class="rounded border px-3 py-2">
                    </div>
                    <button class="w-fit rounded bg-indigo-600 px-4 py-2 font-bold text-white">Simpan Profil</button>
                </form>
            </details>

            <div class="grid gap-6 md:grid-cols-2">
                <section class="glass-panel rounded-2xl bg-white p-5 sm:p-6">
                    <h2 class="mb-4 font-bold">Ringkasan Perusahaan</h2>
                    <dl class="space-y-3 text-sm">
                        <div><dt class="text-slate-500">Brand</dt><dd>{{ $client->brand_name ?: '-' }}</dd></div>
                        <div><dt class="text-slate-500">Target market</dt><dd>{{ implode(', ', $client->target_market ?? []) ?: '-' }}</dd></div>
                        <div><dt class="text-slate-500">Kontak / WhatsApp</dt><dd>{{ $client->phone ?: '-' }} / {{ $client->wa_business_number ?: '-' }}</dd></div>
                        <div><dt class="text-slate-500">Email sistem</dt><dd>{{ $client->system_email ?: '-' }}</dd></div>
                        <div><dt class="text-slate-500">Akun sosial</dt><dd>{{ collect($client->social_media ?? [])->except('facebook_pic')->filter()->implode(', ') ?: '-' }}</dd></div>
                    </dl>
                </section>
                <section class="glass-panel min-w-0 rounded-2xl bg-white p-5 sm:p-6">
                    <h2 class="mb-4 font-bold">Legalitas & KBLI</h2>
                    <p class="mb-3 break-words text-sm">NIB: {{ $client->nib ?: '-' }} · NPWP: {{ $client->npwp ?: '-' }}<br>{{ $client->office_address ?: '-' }}</p>
                    @foreach($client->kblis as $kbli)
                        <details class="mb-2 rounded-lg bg-slate-50 p-3">
                            <summary class="cursor-pointer"><b>{{ $kbli->kbli_code }}</b> — {{ $kbli->title }}</summary>
                            <form method="POST" action="{{ route('admin.clients.kblis.update', [$client, $kbli]) }}" class="mt-3 grid gap-2">
                                @csrf @method('PUT')
                                <input name="kbli_code" required value="{{ $kbli->kbli_code }}" placeholder="Kode KBLI" class="rounded border px-2 py-2">
                                <input name="title" required value="{{ $kbli->title }}" placeholder="Nama bidang usaha" class="rounded border px-2 py-2">
                                <input name="license_status" value="{{ $kbli->license_status }}" placeholder="Status izin" class="rounded border px-2 py-2">
                                <input name="location" value="{{ $kbli->location }}" placeholder="Lokasi" class="rounded border px-2 py-2">
                                <button class="w-fit rounded bg-indigo-600 px-3 py-2 text-white">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.clients.kblis.destroy', [$client, $kbli]) }}" onsubmit="return confirm('Hapus KBLI ini?')" class="mt-2">
                                @csrf @method('DELETE')<button class="text-sm font-bold text-red-600">Hapus KBLI</button>
                            </form>
                        </details>
                    @endforeach
                    <form method="POST" action="{{ route('admin.clients.kblis.store', $client) }}" class="mt-4 grid gap-2 border-t pt-4">
                        @csrf
                        <strong>Tambah KBLI</strong>
                        <input name="kbli_code" required placeholder="Kode, contoh 70203" class="rounded border px-2 py-2">
                        <input name="title" required placeholder="Nama bidang usaha" class="rounded border px-2 py-2">
                        <input name="license_status" placeholder="Status izin" class="rounded border px-2 py-2">
                        <input name="location" placeholder="Lokasi" class="rounded border px-2 py-2">
                        <button class="w-fit rounded bg-indigo-600 px-3 py-2 text-white">Tambah</button>
                    </form>
                </section>
            </div>
        </section>

        <section x-show="tab==='credentials'" x-cloak class="glass-panel rounded-2xl bg-white p-5 sm:p-6">
            <h2 class="mb-2 text-xl font-semibold">Akun & Password</h2>
            <p class="mb-5 text-sm text-slate-600">Password terenkripsi. Nilainya hanya diambil admin saat diminta dan tidak dimasukkan ke halaman awal.</p>
            <div class="mb-6 grid gap-4 md:grid-cols-2">
                @forelse($credentials as $credential)
                    <details x-data="{revealed:false,secret:'',loading:false,error:'',async loadSecret(){if(this.secret)return this.secret;this.loading=true;this.error='';try{const response=await fetch('{{ route('admin.clients.credentials.secret', [$client, $credential]) }}',{credentials:'same-origin',headers:{'Accept':'application/json'}});if(!response.ok)throw new Error('Tidak dapat mengambil password.');this.secret=(await response.json()).secret_value;return this.secret}catch(error){this.error=error.message;return null}finally{this.loading=false}},async toggleSecret(){if(this.revealed){this.revealed=false;return}if(await this.loadSecret())this.revealed=true},async copySecret(){const secret=await this.loadSecret();if(secret)await navigator.clipboard.writeText(secret)}}" class="rounded-xl border p-4">
                        <summary class="cursor-pointer font-bold">{{ $credentialTitles[$credential->platform] }} <span class="text-xs font-normal text-slate-500">{{ $credential->verification_status }}</span></summary>
                        <p class="mt-2 break-all text-sm">{{ $credential->username_or_email ?: 'Username belum diisi' }}</p>
                        <div class="my-2 flex flex-wrap items-center gap-2">
                            <span x-text="revealed ? secret : '••••••••'" class="rounded bg-slate-100 px-3 py-2"></span>
                            <button type="button" @click="toggleSecret()" class="glass-btn-secondary min-h-11 rounded-lg px-3 py-2 text-xs" x-text="loading?'Memuat...':(revealed?'Sembunyikan':'Lihat password')"></button>
                            <button type="button" @click="copySecret()" class="glass-btn-secondary min-h-11 rounded-lg px-3 py-2 text-xs">Salin</button>
                            <span x-show="error" x-text="error" class="text-xs text-red-600"></span>
                        </div>
                        <form method="POST" action="{{ route('admin.clients.credentials.update', [$client, $credential]) }}" class="grid gap-2 border-t pt-3">
                            @csrf @method('PUT')
                            <input name="username_or_email" value="{{ $credential->username_or_email }}" placeholder="Username / email" class="rounded border px-3 py-2">
                            <input name="secret_value" type="password" placeholder="Password baru (kosongkan agar tidak berubah)" class="rounded border px-3 py-2">
                            <select name="verification_status" class="rounded border px-3 py-2">
                                @foreach(['SUDAH LENGKAP', 'MASIH PROSES', 'BELUM DITERIMA'] as $status)
                                    <option @selected($credential->verification_status === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                            <button class="w-fit rounded bg-indigo-600 px-3 py-2 text-white">Simpan perubahan</button>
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
                <button class="w-fit rounded bg-indigo-600 px-4 py-2 font-bold text-white">Simpan Akun</button>
            </form>
        </section>

        <section x-show="tab==='reviews'" x-cloak class="glass-panel rounded-2xl bg-white p-5 sm:p-6">
            <h2 class="mb-2 text-xl font-semibold">Review Form 1–4</h2>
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
                        <button class="mt-3 rounded bg-indigo-600 px-4 py-2 text-sm font-bold text-white">Simpan Review</button>
                    </form>
                @endforeach
            </div>
        </section>

        <section class="mt-10 rounded-xl border border-red-200 bg-red-50/40 p-5 sm:flex sm:items-center sm:justify-between sm:gap-6">
            <div>
                <h2 class="font-semibold text-red-900">Zona berbahaya</h2>
                <p class="mt-1 text-sm text-red-700">Menghapus klien juga menghapus data terkait dan tidak dapat dibatalkan.</p>
            </div>
            <form method="POST" action="{{ route('admin.clients.destroy', $client) }}" onsubmit="return confirm('Hapus klien {{ addslashes($client->company_name) }} beserta seluruh data terkait? Tindakan ini tidak dapat dibatalkan.')" class="mt-4 sm:mt-0">
                @csrf @method('DELETE')<button class="rounded-lg border border-red-300 bg-white px-4 py-3 text-sm font-medium text-red-700 hover:bg-red-50">Hapus Klien</button>
            </form>
        </section>
    </main>
</div>
<style>[x-cloak]{display:none!important}</style>
@endsection
