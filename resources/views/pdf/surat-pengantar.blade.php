<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Pengantar - {{ $letter->letter_number ?? 'Draft' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin-top: 2cm;
            margin-bottom: 2cm;
            margin-left: 2.5cm;
            margin-right: 2cm;
        }

        body {
            font-family: 'Times-Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat Resmi */
        .kop-surat {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 20px;
        }

        .kop-lembaga-1 {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 0 0 2px 0;
            text-transform: uppercase;
        }

        .kop-lembaga-2 {
            font-size: 12pt;
            font-weight: bold;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }

        .kop-alamat {
            font-size: 9.5pt;
            font-style: italic;
            margin: 0;
            color: #222;
        }

        /* Judul Surat */
        .judul-surat {
            text-align: center;
            margin-bottom: 22px;
        }

        .judul-teks {
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0 0 3px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .nomor-surat {
            font-size: 10.5pt;
            margin: 0;
        }

        /* Isi Konten Surat */
        .paragraf {
            text-align: justify;
            text-indent: 30px;
            margin-bottom: 12px;
        }

        /* Tabel Data Pemohon */
        .tabel-data {
            width: 100%;
            margin-left: 20px;
            margin-bottom: 14px;
            border-collapse: collapse;
        }

        .tabel-data td {
            padding: 3px 0;
            vertical-align: top;
            font-size: 11pt;
        }

        .tabel-data td.label-col {
            width: 165px;
        }

        .tabel-data td.separator-col {
            width: 15px;
            text-align: center;
        }

        .tabel-data td.value-col {
            font-weight: normal;
        }

        .bold-val {
            font-weight: bold;
        }

        /* Blok Tanda Tangan Elektronik (TTE) */
        .signature-container {
            width: 100%;
            margin-top: 25px;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table td.empty-side {
            width: 50%;
        }

        .signature-table td.sign-side {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }

        .sign-date {
            margin-bottom: 2px;
        }

        .sign-title {
            margin-bottom: 6px;
        }

        .qr-wrapper {
            margin: 6px auto;
            text-align: center;
        }

        .qr-wrapper img,
        .qr-wrapper svg {
            width: 120px;
            height: 120px;
            margin: 0 auto;
            display: inline-block;
        }

        .sign-name {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 6px;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .sign-note {
            font-size: 8.5pt;
            color: #333;
            margin: 0;
            font-style: italic;
        }

        .sign-uuid {
            font-size: 7.5pt;
            font-family: monospace;
            color: #555;
            margin-top: 2px;
        }
    </style>
</head>
<body>

    @php
        // Generate QR Code SVG 120x120px ke URL verifikasi publik
        $verifyUrl = route('surat.verifikasi', ['token' => $letter->verification_token ?? 'preview']);
        
        $qrClass = class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)
            ? \SimpleSoftwareIO\QrCode\Facades\QrCode::class
            : (class_exists(\SimpleSoftwareIO\Facades\QrCode::class) ? \SimpleSoftwareIO\Facades\QrCode::class : null);

        $rawSvg = $qrClass ? $qrClass::format('svg')->size(120)->generate($verifyUrl) : '';
        // Dompdf memerlukan tag <img> dengan data URI base64 agar SVG dirender sempurna ke dalam PDF
        $base64Qr = !empty($rawSvg) ? base64_encode((string) $rawSvg) : null;
    @endphp

    {{-- ============================================================ --}}
    {{-- KOP SURAT RESMI RT 02 / RW 03                                --}}
    {{-- ============================================================ --}}
    <div class="kop-surat">
        <h1 class="kop-lembaga-1">RUKUN TETANGGA 02 / RUKUN WARGA 03</h1>
        <h2 class="kop-lembaga-2">KELURAHAN SUKAMAJU, KECAMATAN COBLONG, KOTA BANDUNG</h2>
        <p class="kop-alamat">Sekretariat: Jl. Cemara No. 12 RT 02 RW 03 Telp: 081234567890</p>
    </div>

    {{-- ============================================================ --}}
    {{-- JUDUL & NOMOR SURAT                                          --}}
    {{-- ============================================================ --}}
    <div class="judul-surat">
        <h3 class="judul-teks">SURAT PENGANTAR</h3>
        <p class="nomor-surat">Nomor: {{ $letter->letter_number ?? '02/.../RT02/XI/2026' }}</p>
    </div>

    {{-- ============================================================ --}}
    {{-- ISI SURAT PENGANTAR                                          --}}
    {{-- ============================================================ --}}
    <p class="paragraf">
        Yang bertanda tangan di bawah ini, Ketua RT 02 / RW 03 Kelurahan Sukamaju, Kecamatan Coblong, Kota Bandung, menerangkan bahwa:
    </p>

    {{-- Tabel Data Pemohon --}}
    <table class="tabel-data">
        <tr>
            <td class="label-col">1. Nama Lengkap</td>
            <td class="separator-col">:</td>
            <td class="value-col bold-val">{{ strtoupper($letter->applicant_name) }}</td>
        </tr>
        <tr>
            <td class="label-col">2. NIK</td>
            <td class="separator-col">:</td>
            <td class="value-col">{{ $letter->applicant_nik }}</td>
        </tr>
        <tr>
            <td class="label-col">3. Nomor Kartu Keluarga</td>
            <td class="separator-col">:</td>
            <td class="value-col">{{ $letter->user->no_kk ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label-col">4. Alamat Lengkap</td>
            <td class="separator-col">:</td>
            <td class="value-col">Jl. Cemara No. 14 RT 02 RW 03 Kel. Sukamaju, Kec. Coblong, Kota Bandung</td>
        </tr>
        <tr>
            <td class="label-col">5. Keperluan</td>
            <td class="separator-col">:</td>
            <td class="value-col">{{ $letter->purpose }}</td>
        </tr>
    </table>

    {{-- Isi Keterangan Dinamis Per Jenis Surat --}}
    <p class="paragraf">
        Orang tersebut di atas adalah benar warga kami yang bertempat tinggal pada alamat tersebut, dan sepanjang pengetahuan kami hingga saat ini berkelakuan baik. Surat pengantar ini diterbitkan secara sah atas permohonan yang bersangkutan untuk keperluan <strong>{{ $letter->purpose }}</strong> ({{ $letter->letterType->name ?? 'Surat Pengantar RT' }}).
    </p>

    <p class="paragraf">
        Demikian surat pengantar ini dibuat dengan sebenar-benarnya untuk dipergunakan sebagaimana mestinya.
    </p>

    {{-- ============================================================ --}}
    {{-- BLOK TANDA TANGAN ELEKTRONIK (TTE & QR CODE)                 --}}
    {{-- ============================================================ --}}
    <div class="signature-container">
        <table class="signature-table">
            <tr>
                <td class="empty-side"></td>
                <td class="sign-side">
                    <div class="sign-date">
                        Bandung, {{ $letter->approved_at ? $letter->approved_at->translatedFormat('d F Y') : now()->translatedFormat('d F Y') }}
                    </div>
                    <div class="sign-title">
                        Mengetahui,<br>
                        @if($letter->is_delegated)
                            a.n. <strong>Ketua Rukun Tetangga 02</strong><br>
                            <span style="font-size: 8pt; font-weight: normal;">(Sekretaris RT)</span>
                        @else
                            <strong>Ketua Rukun Tetangga 02</strong>
                        @endif
                    </div>

                    {{-- QR Code TTE 120x120px --}}
                    <div class="qr-wrapper">
                        @if($base64Qr)
                            <img src="data:image/svg+xml;base64,{{ $base64Qr }}" width="120" height="120" alt="QR Code TTE">
                        @else
                            <div style="width: 120px; height: 120px; border: 1px dashed #000; margin: 0 auto; line-height: 120px; font-size: 9pt;">
                                [QR CODE TTE]
                            </div>
                        @endif
                    </div>

                    {{-- Nama Pejabat Penandatangan --}}
                    <div class="sign-name">
                        ( {{ strtoupper($letter->signed_by ?? 'BAMBANG SUDARMO, S.T.') }} )
                    </div>
                    <p class="sign-note">Ditandatangani secara elektronik</p>
                    <p class="sign-uuid">ID: {{ $letter->verification_token ?? '-' }}</p>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
