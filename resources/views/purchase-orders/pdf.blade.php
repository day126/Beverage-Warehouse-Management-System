<!DOCTYPE html>
<html lang="id">

@php
    $warehouseSetting = \App\Models\WarehouseSetting::current();
@endphp

<head>

    <meta charset="UTF-8">

    <title>Purchase Order</title>

    <style>

        @page {
            margin: 35px 40px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #222;
            line-height: 1.5;
        }

        /* =========================
           HEADER
        ========================= */

        .header {
            width: 100%;
            border-bottom: 2px solid #222;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            border: none;
            padding: 0;
        }

        .company {
            font-size: 22px;
            font-weight: bold;
        }

        .company-subtitle {
            color: #666;
            font-size: 11px;
            margin-top: 3px;
        }

        .document-title {
            text-align: right;
            font-size: 20px;
            font-weight: bold;
        }

        .document-number {
            text-align: right;
            color: #666;
            font-size: 11px;
            margin-top: 3px;
        }


        /* =========================
           INFORMATION
        ========================= */

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        .info-table td {
            border: none;
            padding: 4px 0;
            vertical-align: top;
        }

        .info-label {
            width: 110px;
            font-weight: bold;
        }

        .info-separator {
            width: 15px;
        }


        /* =========================
           ORDER TABLE
        ========================= */

        .order-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .order-table th {
            background: #eeeeee;
            border: 1px solid #cfcfcf;
            padding: 9px;
            font-size: 11px;
            text-align: left;
        }

        .order-table td {
            border: 1px solid #cfcfcf;
            padding: 9px;
            font-size: 11px;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }


        /* =========================
           STATUS
        ========================= */

        .status-box {
            margin-top: 20px;
            border: 1px solid #d0d0d0;
            padding: 10px;
        }

        .status-label {
            font-weight: bold;
        }


        /* =========================
           CATATAN
        ========================= */

        .catatan {
            margin-top: 20px;
        }

        .catatan-title {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .catatan-box {
            border: 1px solid #d0d0d0;
            padding: 10px;
            min-height: 40px;
        }


        /* =========================
           SIGNATURE
        ========================= */

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 60px;
        }

        .signature-table td {
            width: 50%;
            border: none;
            text-align: center;
            vertical-align: top;
        }

        .signature-space {
            height: 65px;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }


        /* =========================
           FOOTER
        ========================= */

        .footer {
            margin-top: 30px;
            padding-top: 8px;
            border-top: 1px solid #ddd;
            font-size: 9px;
            color: #777;
            text-align: center;
        }

    </style>

</head>


<body>


    {{-- =========================
         HEADER
    ========================= --}}

    <div class="header">

        <table class="header-table">

            <tr>

                <td>

                    <div class="company">
                        {{ $warehouseSetting->warehouse_name ?: 'Gudang F&B' }}
                    </div>

                    <div class="company-subtitle">
                        Sistem Manajemen Persediaan Barang
                    </div>

                </td>

                <td>

                    <div class="document-title">
                        PURCHASE ORDER
                    </div>

                    <div class="document-number">

                        PO-{{ str_pad(
                            $purchaseOrder->id,
                            5,
                            '0',
                            STR_PAD_LEFT
                        ) }}

                    </div>

                </td>

            </tr>

        </table>

    </div>


    {{-- =========================
         INFORMASI PO
    ========================= --}}

    <table class="info-table">

        <tr>

            <td class="info-label">
                Tanggal Pesan
            </td>

            <td class="info-separator">
                :
            </td>

            <td>

                {{ \Carbon\Carbon::parse(
                    $purchaseOrder->tanggal_pesan
                )->format('d-m-Y') }}

            </td>

        </tr>


        <tr>

            <td class="info-label">
                Supplier
            </td>

            <td class="info-separator">
                :
            </td>

            <td>
                {{ $purchaseOrder->supplier ?? '-' }}
            </td>

        </tr>


        <tr>

            <td class="info-label">
                Status
            </td>

            <td class="info-separator">
                :
            </td>

            <td>

                {{ ucfirst(
                    $purchaseOrder->status
                ) }}

            </td>

        </tr>

    </table>


    {{-- =========================
         DETAIL BARANG
    ========================= --}}

    <table class="order-table">

        <thead>

            <tr>

                <th style="width: 18%;">
                    Kode Barang
                </th>

                <th style="width: 42%;">
                    Nama Barang
                </th>

                <th style="width: 15%;" class="center">
                    Jumlah
                </th>

                <th style="width: 25%;">
                    Satuan
                </th>

            </tr>

        </thead>


        <tbody>

            <tr>

                <td>

                    {{ $purchaseOrder->barang->kode_barang ?? '-' }}

                </td>


                <td>

                    {{ $purchaseOrder->barang->nama_barang ?? '-' }}

                </td>


                <td class="center">

                    {{ $purchaseOrder->jumlah_pesan }}

                </td>


                <td>

                    {{ $purchaseOrder->satuan }}

                </td>

            </tr>

        </tbody>

    </table>


    {{-- =========================
         STATUS
    ========================= --}}

    <div class="status-box">

        <span class="status-label">
            Status Pesanan:
        </span>

        {{ ucfirst($purchaseOrder->status) }}

    </div>


    {{-- =========================
         CATATAN
    ========================= --}}

    <div class="catatan">

        <div class="catatan-title">
            Catatan
        </div>


        <div class="catatan-box">

            {{ $purchaseOrder->catatan ?? 'Tidak ada catatan.' }}

        </div>

    </div>


    {{-- =========================
         TANDA TANGAN
    ========================= --}}

    <table class="signature-table">

        <tr>

            <td>

                Dibuat oleh,

                <div class="signature-space"></div>

                <div class="signature-name">
                    Admin
                </div>

            </td>


            <td>

                Disetujui oleh,

                <div class="signature-space"></div>

                <div class="signature-name">
                    Penanggung Jawab
                </div>

            </td>

        </tr>

    </table>


    {{-- =========================
         FOOTER
    ========================= --}}

    <div class="footer">

        Dokumen ini dibuat secara otomatis oleh
        Sistem Manajemen Persediaan {{ $warehouseSetting->warehouse_name ?: 'Gudang F&B' }}.

        <br>

        Dicetak pada
        {{ now()->format('d-m-Y H:i') }}

    </div>


</body>

</html>