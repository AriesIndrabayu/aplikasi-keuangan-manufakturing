<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Posted Transactions</title>
    <style>
        @page {
            size: A3 landscape;
            margin: 18px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 7px;
            color: #222;
        }

        .header {
            text-align: center;
            margin-bottom: 14px;
        }

        .company {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .report-title {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th, td {
            border: 1px solid #777;
            padding: 4px 3px;
            vertical-align: top;
            overflow-wrap: break-word;
        }

        th {
            background-color: #e9ecef;
            text-align: center;
        }

        .text-right {
            text-align: right;
            white-space: nowrap;
        }

        .text-center {
            text-align: center;
        }

        .footer {
            margin-top: 12px;
            font-size: 8px;
            text-align: right;
            color: #555;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">{{ $companyName }}</div>
        <div class="report-title">LAPORAN POSTED TRANSACTIONS</div>
        <div>
            Periode:
            {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d-m-Y') : 'Semua tanggal' }}
            s.d.
            {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d-m-Y') : 'Semua tanggal' }}
        </div>
        <div>Total baris jurnal: {{ count($data) }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID Jurnal</th>
                <th>No. Jurnal</th>
                <th>Tanggal</th>
                <th>Jenis Sumber</th>
                <th>ID Sumber</th>
                <th>Deskripsi Jurnal</th>
                <th>Status</th>
                <th>Reversal Of ID</th>
                <th>ID Baris</th>
                <th>ID Akun</th>
                <th>Kode Akun</th>
                <th>Nama Akun</th>
                <th>Deskripsi Baris</th>
                <th>Debit</th>
                <th>Kredit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $row)
                <tr>
                    <td>{{ $row['journal_entry_id'] ?? '-' }}</td>
                    <td>{{ $row['journal_number'] ?? '-' }}</td>
                    <td>
                        {{ !empty($row['journal_date']) ? \Carbon\Carbon::parse($row['journal_date'])->format('d-m-Y') : '-' }}
                    </td>
                    <td>{{ $row['source_type'] ?? '-' }}</td>
                    <td>{{ $row['source_id'] ?? '-' }}</td>
                    <td>{{ $row['journal_description'] ?? '-' }}</td>
                    <td>{{ $row['status'] ?? '-' }}</td>
                    <td>{{ $row['reversal_of_id'] ?? '-' }}</td>
                    <td>{{ $row['journal_line_id'] ?? '-' }}</td>
                    <td>{{ $row['account_id'] ?? '-' }}</td>
                    <td>{{ $row['account_code'] ?? '-' }}</td>
                    <td>{{ $row['account_name'] ?? '-' }}</td>
                    <td>{{ $row['line_description'] ?? '-' }}</td>
                    <td class="text-right">
                        {{ number_format((float) ($row['debit'] ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="text-right">
                        {{ number_format((float) ($row['credit'] ?? 0), 2, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="15" class="text-center">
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
