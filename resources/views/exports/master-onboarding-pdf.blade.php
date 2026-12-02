<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#1e293b}
        h1{font-size:22px;margin-bottom:4px}
        h2{border-bottom:2px solid #4f46e5;padding-bottom:6px;margin-top:24px;font-size:15px}
        h3{margin:18px 0 8px;font-size:12px}
        .box{border:1px solid #cbd5e1;padding:10px;margin:8px 0}
        .row{margin:5px 0}
        .muted{color:#64748b}
        table{width:100%;border-collapse:collapse}
        th,td{border:1px solid #cbd5e1;padding:6px;text-align:left;vertical-align:top}
        th{background:#f1f5f9}
    </style>
</head>
<body>
    @php
        $moduleTitles = [
            1 => 'Profil Produk & Perusahaan',
            2 => 'Legalitas',
            3 => 'Kontak & Akun Sosial',
            4 => 'Akun & Password',
        ];
        $moduleProgress = $client->onboarding_module_progress;
        $driveStatus = [
            'ready' => 'Siap',
            'pending' => 'Sedang diproses',
            'failed' => 'Gagal dibuat',
        ][$client->drive_provisioning_status] ?? 'Belum dibuat';
    @endphp

    <h1>Ringkasan Onboarding Klien</h1>
    <p class="muted">{{ $client->company_name }} · {{ $client->brand_name ?: 'Tanpa brand' }}</p>

    <h2>Progress Form 1–4</h2>
    <table>
        <thead><tr><th>Form</th><th>Kelengkapan</th><th>Status review</th><th>Catatan</th></tr></thead>
        <tbody>
            @foreach($moduleTitles as $module => $title)
                @php($review = $client->onboardingItems->firstWhere('item_name', 'Portal Modul '.$module.' Review'))
                <tr>
                    <td>Form {{ $module }} — {{ $title }}</td>
                    <td>{{ $moduleProgress[$module] ? 'Lengkap' : 'Belum lengkap' }}</td>
                    <td>{{ $review?->status ?: 'MASIH PROSES' }}</td>
                    <td>{{ $review?->detail_notes ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Profil Produk & Perusahaan</h2>
    <div class="box">
        <div class="row"><b>Nama perusahaan:</b> {{ $client->company_name }}</div>
        <div class="row"><b>Nama brand:</b> {{ $client->brand_name ?: '-' }}</div>
        <div class="row"><b>Tahun berdiri:</b> {{ $client->established_year ?: '-' }}</div>
        <div class="row"><b>Sejarah:</b> {{ $client->company_history ?: '-' }}</div>
        <div class="row"><b>Positioning:</b> {{ $client->positioning_statement ?: '-' }}</div>
        <div class="row"><b>Target market:</b> {{ implode(', ', $client->target_market ?? []) ?: '-' }}</div>
    </div>

    <h2>Legalitas & KBLI</h2>
    <div class="box">
        <div class="row"><b>NIB:</b> {{ $client->nib ?: '-' }}</div>
        <div class="row"><b>NPWP:</b> {{ $client->npwp ?: '-' }}</div>
        <div class="row"><b>Alamat kantor:</b> {{ $client->office_address ?: '-' }}</div>
        <div class="row"><b>Alamat workshop:</b> {{ $client->workshop_address ?: '-' }}</div>
    </div>
    @if($client->kblis->isNotEmpty())
        <table>
            <thead><tr><th>Kode KBLI</th><th>Bidang usaha</th><th>Status izin</th><th>Lokasi</th></tr></thead>
            <tbody>
                @foreach($client->kblis as $kbli)
                    <tr><td>{{ $kbli->kbli_code }}</td><td>{{ $kbli->title }}</td><td>{{ $kbli->license_status ?: '-' }}</td><td>{{ $kbli->location ?: '-' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">Belum ada data KBLI.</p>
    @endif

    <h2>Kontak, Akun Sosial & Google Drive</h2>
    <div class="box">
        <div class="row"><b>Telepon:</b> {{ $client->phone ?: '-' }}</div>
        <div class="row"><b>WhatsApp Business:</b> {{ $client->wa_business_number ?: '-' }}</div>
        <div class="row"><b>Email sistem:</b> {{ $client->system_email ?: '-' }}</div>
        <div class="row"><b>Email akses Drive:</b> {{ $client->drive_access_email ?: '-' }}</div>
        <div class="row"><b>Instagram:</b> {{ $client->social_media['instagram'] ?? '-' }}</div>
        <div class="row"><b>LinkedIn:</b> {{ $client->social_media['linkedin'] ?? '-' }}</div>
        <div class="row"><b>Facebook:</b> {{ $client->social_media['facebook'] ?? '-' }}</div>
        <div class="row"><b>Status folder Drive:</b> {{ $driveStatus }}</div>
        <div class="row"><b>Folder dokumen:</b> {{ $client->drive_folder_url ?: '-' }}</div>
    </div>
    <p class="muted">Password akun tidak dicantumkan dalam PDF. Klien mengirim dokumen pendukung dan product knowledge langsung ke folder Drive.</p>
</body>
</html>
