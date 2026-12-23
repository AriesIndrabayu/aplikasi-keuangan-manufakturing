<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Neraca</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 20px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #222;
        }

        .header {
            text-align: center;
            margin-bottom: 18px;
        }

        .company {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .report-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .period {
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #777;
            padding: 6px;
        }

        th {
            background-color: #e9ecef;
            text-align: center;
            font-weight: bold;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .footer {
            margin-top: 15px;
            font-size: 9px;
            text-align: right;
            color: #555;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">{{ $companyName }}</div>
        <div class="report-title">LAPORAN NERACA</div>
        <div class="period">
            Posisi per {{ \Carbon\Carbon::parse($asOfDate)->format('d-m-Y') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 12%;">Kode Akun</th>
                <th style="width: 33%;">Nama Akun</th>
                <th style="width: 15%;">Jenis Akun</th>
                <th style="width: 13%;">Total Debit</th>
                <th style="width: 13%;">Total Kredit</th>
                <th style="width: 14%;">Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $row)
                <tr>
                    <td>{{ $row->account_code ?? '-' }}</td>
                    <td>{{ $row->account_name ?? '-' }}</td>
                    <td>{{ $row->account_type ?? '-' }}</td>
                    <td class="text-right">
                        {{ number_format((float) ($row->total_debit ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="text-right">
                        {{ number_format((float) ($row->total_credit ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="text-right">
                        {{ number_format((float) ($row->balance ?? 0), 2, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">
                        Tidak ada data untuk ditampilkan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada {{ now()->format('d-m-Y H:i:s') }}
    </div>
</body>
</html>
