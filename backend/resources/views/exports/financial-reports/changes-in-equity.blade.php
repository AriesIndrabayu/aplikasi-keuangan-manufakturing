<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Perubahan Ekuitas</title>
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
        <div class="report-title">LAPORAN PERUBAHAN EKUITAS</div>
        <div>
            Periode
            {{ \Carbon\Carbon::parse($dateFrom)->format('d-m-Y') }}
            s.d.
            {{ \Carbon\Carbon::parse($dateTo)->format('d-m-Y') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 12%;">Kode Akun</th>
                <th style="width: 25%;">Nama Akun</th>
                <th style="width: 13%;">Saldo Awal</th>
                <th style="width: 12%;">Total Debit</th>
                <th style="width: 12%;">Total Kredit</th>
                <th style="width: 13%;">Pergerakan</th>
                <th style="width: 13%;">Saldo Akhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $row)
                <tr>
                    <td>{{ $row['account_code'] ?? '-' }}</td>
                    <td>{{ $row['account_name'] ?? '-' }}</td>
                    <td class="text-right">
                        {{ number_format((float) ($row['opening_balance'] ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="text-right">
                        {{ number_format((float) ($row['total_debit'] ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="text-right">
                        {{ number_format((float) ($row['total_credit'] ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="text-right">
                        {{ number_format((float) ($row['period_movement'] ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="text-right">
                        {{ number_format((float) ($row['closing_balance'] ?? 0), 2, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">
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
