<table>
    <thead>
        <tr>
            <th colspan="4" style="font-size: 16px; font-weight: bold; text-align: center;">LAPORAN DASHBOARD COMMAND CENTER</th>
        </tr>
        <tr>
            <th colspan="4" style="text-align: center;">
                Periode: {{ $date_start && $date_end ? $date_start . ' s/d ' . $date_end : 'Tahun ' . $year }}
            </th>
        </tr>
        <tr>
            <th>Kategori</th>
            <th>Metrik</th>
            <th>Nilai</th>
            <th>Keterangan</th>
        </tr>
    </thead>
    <tbody>
        @if(isset($finance['stats']))
            <tr>
                <td>Keuangan</td>
                <td>Total Pendapatan (Revenue)</td>
                <td>{{ $finance['stats']['revenue'] ?? 0 }}</td>
                <td>Pemasukan dari Sales, Equity, Loan</td>
            </tr>
            <tr>
                <td>Keuangan</td>
                <td>Total Pengeluaran (Expense)</td>
                <td>{{ $finance['stats']['expense'] ?? 0 }}</td>
                <td>Pengeluaran Operasional & Modal</td>
            </tr>
            <tr>
                <td>Keuangan</td>
                <td>Laba Bersih (Net Profit)</td>
                <td>{{ $finance['stats']['net_profit'] ?? 0 }}</td>
                <td>Revenue dikurangi Expense</td>
            </tr>
            <tr>
                <td>Keuangan</td>
                <td>Total Likuiditas (Cash/Bank)</td>
                <td>{{ $finance['stats']['liquidity_balance'] ?? 0 }}</td>
                <td>Saldo Kas Aktif</td>
            </tr>
            <tr>
                <td>Keuangan</td>
                <td>Kebocoran (Leakage) Bulan Ini</td>
                <td>{{ $finance['stats']['leakage_this_month'] ?? 0 }}</td>
                <td>Nilai Retur & Penyesuaian</td>
            </tr>
        @endif
        
        @if(isset($sales['stats']['so_breakdown']))
            <tr>
                <td>Sales Orders</td>
                <td>Total SO</td>
                <td>{{ $sales['stats']['so_breakdown']['total'] ?? 0 }}</td>
                <td>Keseluruhan SO</td>
            </tr>
            <tr>
                <td>Sales Orders</td>
                <td>SO Selesai (Completed)</td>
                <td>{{ $sales['stats']['so_breakdown']['completed'] ?? 0 }}</td>
                <td>Selesai</td>
            </tr>
            <tr>
                <td>Sales Orders</td>
                <td>Nilai Total SO</td>
                <td>{{ $sales['stats']['so_breakdown']['total_value'] ?? 0 }}</td>
                <td>Nilai Total</td>
            </tr>
        @endif

        @if(isset($invoices['stats']))
            <tr>
                <td>Invoices / AR</td>
                <td>Total Invoice</td>
                <td>{{ $invoices['stats']['total_invoices'] ?? 0 }}</td>
                <td>Total Invoice Terbit</td>
            </tr>
            <tr>
                <td>Invoices / AR</td>
                <td>Nilai Penjualan</td>
                <td>{{ $invoices['stats']['total_sales_value'] ?? 0 }}</td>
                <td>Total Sales</td>
            </tr>
            <tr>
                <td>Invoices / AR</td>
                <td>Total Piutang (AR)</td>
                <td>{{ $invoices['stats']['receivables_filtered'] ?? 0 }}</td>
                <td>Piutang Berjalan</td>
            </tr>
        @endif
    </tbody>
</table>
