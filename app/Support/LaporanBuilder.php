<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanBuilder
{
    private const BOTH = [User::ROLE_MANAJER, User::ROLE_HEAD_BAR];

    public const NET_KELUAR_SQL = "SUM(CASE WHEN jenis = 'keluar' AND voids_transaksi_id IS NULL THEN jumlah WHEN jenis = 'masuk' AND voids_transaksi_id IS NOT NULL THEN -jumlah ELSE 0 END)";

    /** @var array<string, array{title: string, description: string, icon: string, roles: array<int, string>, period: bool, kategori: bool, limit: bool}> */
    public const TYPES = [
        'stok-akhir' => [
            'title' => 'Laporan Stok Akhir',
            'description' => 'Stok awal, total masuk, total keluar, dan stok akhir per barang.',
            'icon' => 'inventory_2',
            'roles' => self::BOTH,
            'period' => true,
            'kategori' => true,
            'limit' => false,
        ],
        'bulanan' => [
            'title' => 'Laporan Bulanan',
            'description' => 'Stok awal, barang masuk, barang keluar, dan stok akhir per bulan.',
            'icon' => 'calendar_month',
            'roles' => self::BOTH,
            'period' => true,
            'kategori' => true,
            'limit' => false,
        ],
        'barang-masuk' => [
            'title' => 'Laporan Barang Masuk',
            'description' => 'Riwayat transaksi barang masuk.',
            'icon' => 'input',
            'roles' => self::BOTH,
            'period' => true,
            'kategori' => false,
            'limit' => false,
        ],
        'barang-keluar' => [
            'title' => 'Laporan Barang Keluar',
            'description' => 'Riwayat transaksi barang keluar beserta user yang menginput.',
            'icon' => 'output',
            'roles' => self::BOTH,
            'period' => true,
            'kategori' => false,
            'limit' => false,
        ],
        'penggunaan' => [
            'title' => 'Laporan Penggunaan Barang',
            'description' => 'Rekapitulasi total barang terpakai pada periode tertentu.',
            'icon' => 'local_bar',
            'roles' => self::BOTH,
            'period' => true,
            'kategori' => true,
            'limit' => false,
        ],
        'top-barang' => [
            'title' => 'Barang Paling Banyak Keluar',
            'description' => 'Peringkat barang dengan pengeluaran terbanyak (Top Moving Items).',
            'icon' => 'trending_up',
            'roles' => self::BOTH,
            'period' => true,
            'kategori' => false,
            'limit' => true,
        ],
        'kartu-stok' => [
            'title' => 'Kartu Stok',
            'description' => 'Riwayat mutasi dan saldo berjalan per barang.',
            'icon' => 'receipt_long',
            'roles' => self::BOTH,
            'period' => true,
            'kategori' => false,
            'limit' => false,
        ],
        'selisih-stok' => [
            'title' => 'Laporan Selisih Stok',
            'description' => 'Perbandingan stok sistem dengan stok fisik.',
            'icon' => 'rule',
            'roles' => self::BOTH,
            'period' => false,
            'kategori' => true,
            'limit' => false,
        ],
    ];

    /**
     * @return array{start: string, end: string, kategori: ?string, limit: int, barang_id: ?int}
     */
    public static function filters(Request $request): array
    {
        $valid = fn (?string $value): bool => $value !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && strtotime($value) !== false;

        $start = $request->query('start');
        $end = $request->query('end');
        $start = is_string($start) && $valid($start) ? $start : Carbon::now()->startOfMonth()->toDateString();
        $end = is_string($end) && $valid($end) ? $end : Carbon::now()->toDateString();

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        $kategori = $request->query('kategori');
        $limit = (int) $request->query('limit', 10);

        return [
            'start' => $start,
            'end' => $end,
            'kategori' => is_string($kategori) && $kategori !== '' ? $kategori : null,
            'limit' => $limit === 20 ? 20 : 10,
            'barang_id' => filter_var($request->query('barang_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
        ];
    }

    /**
     * @param  array{start: string, end: string, kategori: ?string, limit: int, barang_id: ?int}  $f
     * @return array{title: string, columns: array<int, array{key: string, label: string, type: string}>, rows: Collection<int, array<string, mixed>>, summary: array<string, string>, footer: ?array<string, string>}
     */
    public static function build(string $type, array $f): array
    {
        $result = match ($type) {
            'stok-akhir' => self::stokAkhir($f),
            'bulanan' => self::stokAkhir($f, true),
            'barang-masuk' => self::mutasi('masuk', $f),
            'barang-keluar' => self::mutasi('keluar', $f),
            'penggunaan' => self::penggunaan($f),
            'top-barang' => self::topBarang($f),
            'kartu-stok' => self::kartuStok($f),
            'selisih-stok' => self::selisih($f),
        };

        $result['title'] = self::TYPES[$type]['title'];
        $result['footer'] ??= null;

        return $result;
    }

    public static function kategoriOptions(bool $includeTrashed = false): Collection
    {
        return Barang::query()
            ->when($includeTrashed, fn ($query) => $query->withTrashed())
            ->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori');
    }

    /**
     * @return Collection<int, Barang>
     */
    private static function barangs(array $f, bool $includeTrashed = true): Collection
    {
        return Barang::query()
            ->when($includeTrashed, fn ($query) => $query->withTrashed())
            ->when($f['kategori'], fn ($q, $k) => $q->where('kategori', $k))
            ->orderBy('nama_barang')
            ->get();
    }

    /**
     * Jumlah per barang per jenis, dibatasi tanggal opsional.
     *
     * @return Collection<int, Collection<string, int>>
     */
    private static function totals(?string $from, ?string $to, bool $monthly = false): Collection
    {
        return TransaksiStok::query()
            ->select('barang_id', 'jenis', DB::raw('SUM(jumlah) as total'))
            ->when($monthly, function ($q) use ($from, $to) {
                $month = Carbon::parse($from);
                $q->where('tanggal', '>=', $from)
                    ->where('tanggal', '<', Carbon::parse($to)->addDay()->toDateString())
                    ->whereMonth('tanggal', $month->month)
                    ->whereYear('tanggal', $month->year);
            }, function ($q) use ($from, $to) {
                $q->when($from, fn ($q) => $q->where('tanggal', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('tanggal', '<=', $to));
            })
            ->groupBy('barang_id', 'jenis')
            ->get()
            ->groupBy('barang_id')
            ->map(fn ($rows) => $rows->pluck('total', 'jenis')->map(fn ($v) => (int) $v));
    }

    private static function stokAkhir(array $f, bool $monthly = false): array
    {
        $period = self::totals($f['start'], $f['end'], $monthly);
        $sinceStart = self::totals($f['start'], null);

        $rows = self::barangs($f)->map(function (Barang $b) use ($period, $sinceStart) {
            $masuk = (int) ($period[$b->id]['masuk'] ?? 0);
            $keluar = (int) ($period[$b->id]['keluar'] ?? 0);
            $net = (int) ($sinceStart[$b->id]['masuk'] ?? 0) - (int) ($sinceStart[$b->id]['keluar'] ?? 0);
            $awal = $b->stok - $net;

            return [
                'kode_barang' => $b->kode_barang,
                'nama_barang' => $b->nama_barang,
                'kategori' => $b->kategori,
                'stok_awal' => $awal,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'stok_akhir' => $awal + $masuk - $keluar,
            ];
        })->values();

        return [
            'columns' => [
                ['key' => 'kode_barang', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text'],
                ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'text'],
                ['key' => 'stok_awal', 'label' => 'Stok Awal', 'type' => 'int'],
                ['key' => 'masuk', 'label' => 'Total Masuk', 'type' => 'int'],
                ['key' => 'keluar', 'label' => 'Total Keluar', 'type' => 'int'],
                ['key' => 'stok_akhir', 'label' => 'Stok Akhir', 'type' => 'int'],
            ],
            'rows' => $rows,
            'summary' => [
                'Jumlah Barang' => (string) $rows->count(),
                'Total Masuk' => self::int($rows->sum('masuk')),
                'Total Keluar' => self::int($rows->sum('keluar')),
                'Total Stok Akhir' => self::int($rows->sum('stok_akhir')),
            ],
        ];
    }

    private static function mutasi(string $jenis, array $f): array
    {
        $rows = TransaksiStok::query()
            ->with(['barang', 'user', 'cancelledBy'])
            ->where('jenis', $jenis)
            ->whereDate('tanggal', '>=', $f['start'])
            ->whereDate('tanggal', '<=', $f['end'])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(fn (TransaksiStok $t) => [
                'tanggal' => $t->tanggal->format('d/m/Y'),
                'kode_barang' => $t->barang?->kode_barang,
                'nama_barang' => $t->barang?->nama_barang,
                'jumlah' => $t->jumlah,
                'user' => $t->user?->name,
                'referensi' => $t->referensi,
                'nomor_requisition' => $t->nomor_requisition,
                'keterangan' => $t->keterangan,
                'status' => $t->voids_transaksi_id ? 'Pembatalan #'.$t->voids_transaksi_id : ($t->cancelled_at ? 'Dibatalkan' : 'Aktif'),
            ])->values();

        $label = $jenis === 'masuk' ? 'Masuk' : 'Keluar';

        return [
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'text'],
                ['key' => 'kode_barang', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text'],
                ['key' => 'jumlah', 'label' => "Jumlah {$label}", 'type' => 'int'],
                ['key' => 'user', 'label' => $jenis === 'masuk' ? 'Diinput Oleh' : 'User / Bartender', 'type' => 'text'],
                ['key' => 'nomor_requisition', 'label' => 'Nomor Requisition', 'type' => 'text'],
                ['key' => 'referensi', 'label' => 'Referensi', 'type' => 'text'],
                ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                'Jumlah Transaksi' => (string) $rows->count(),
                "Total {$label}" => self::int($rows->sum('jumlah')),
            ],
        ];
    }

    private static function aggregateKeluar(array $f): Collection
    {
        $keluar = TransaksiStok::query()
            ->select('barang_id')
            ->selectRaw(self::NET_KELUAR_SQL.' as total')
            ->selectRaw("SUM(CASE WHEN jenis = 'keluar' AND voids_transaksi_id IS NULL THEN 1 ELSE 0 END) as n")
            ->whereDate('tanggal', '>=', $f['start'])
            ->whereDate('tanggal', '<=', $f['end'])
            ->groupBy('barang_id')
            ->get()->keyBy('barang_id');

        return self::barangs($f)->map(fn (Barang $b) => [
            'kode_barang' => $b->kode_barang,
            'nama_barang' => $b->nama_barang,
            'kategori' => $b->kategori,
            'transaksi' => (int) ($keluar[$b->id]->n ?? 0),
            'keluar' => (int) ($keluar[$b->id]->total ?? 0),
        ])->filter(fn (array $r) => $r['keluar'] !== 0 || $r['transaksi'] > 0)->values();
    }

    private static function kartuStok(array $f): array
    {
        $barang = $f['barang_id'] ? Barang::withTrashed()->find($f['barang_id']) : null;
        $rows = collect();
        $saldoAwal = 0;
        if ($barang !== null) {
            $sinceStart = self::totals($f['start'], null);
            $saldoAwal = $barang->stok - (int) ($sinceStart[$barang->id]['masuk'] ?? 0)
                + (int) ($sinceStart[$barang->id]['keluar'] ?? 0);
            $saldo = $saldoAwal;
            $transactions = TransaksiStok::query()->where('barang_id', $barang->id)
                ->whereDate('tanggal', '>=', $f['start'])->whereDate('tanggal', '<=', $f['end'])
                ->orderBy('tanggal')->orderBy('id')->get();
            foreach ($transactions as $transaction) {
                $masuk = $transaction->jenis === 'masuk' ? $transaction->jumlah : 0;
                $keluar = $transaction->jenis === 'keluar' ? $transaction->jumlah : 0;
                $saldo += $masuk - $keluar;
                $rows->push([
                    'tanggal' => $transaction->tanggal->format('d/m/Y'),
                    'referensi' => $transaction->nomor_requisition ?? $transaction->referensi,
                    'keterangan' => $transaction->keterangan,
                    'masuk' => $masuk,
                    'keluar' => $keluar,
                    'saldo' => $saldo,
                ]);
            }
        }

        return [
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'text'],
                ['key' => 'referensi', 'label' => 'Referensi', 'type' => 'text'],
                ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'text'],
                ['key' => 'masuk', 'label' => 'Masuk', 'type' => 'int'],
                ['key' => 'keluar', 'label' => 'Keluar', 'type' => 'int'],
                ['key' => 'saldo', 'label' => 'Saldo', 'type' => 'int'],
            ],
            'rows' => $rows,
            'summary' => [
                'Barang' => $barang ? $barang->nama_barang.' ('.$barang->kode_barang.')' : 'Pilih barang',
                'Saldo Awal' => self::int($saldoAwal),
                'Saldo Akhir' => self::int($saldoAwal + $rows->sum('masuk') - $rows->sum('keluar')),
            ],
        ];
    }

    private static function penggunaan(array $f): array
    {
        $rows = self::aggregateKeluar($f)->sortByDesc('keluar')->values();

        return [
            'columns' => [
                ['key' => 'kode_barang', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text'],
                ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'text'],
                ['key' => 'transaksi', 'label' => 'Jumlah Transaksi', 'type' => 'int'],
                ['key' => 'keluar', 'label' => 'Total Terpakai', 'type' => 'int'],
            ],
            'rows' => $rows,
            'summary' => [
                'Jenis Barang Terpakai' => (string) $rows->count(),
                'Total Transaksi' => self::int($rows->sum('transaksi')),
                'Total Botol Terpakai' => self::int($rows->sum('keluar')),
            ],
        ];
    }

    private static function topBarang(array $f): array
    {
        $rows = self::aggregateKeluar(['kategori' => null] + $f)
            ->filter(fn (array $row) => $row['keluar'] > 0)
            ->sortByDesc('keluar')
            ->take($f['limit'])
            ->values()
            ->map(fn (array $r, int $i) => ['rank' => $i + 1] + $r);

        return [
            'columns' => [
                ['key' => 'rank', 'label' => '#', 'type' => 'int'],
                ['key' => 'kode_barang', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text'],
                ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'text'],
                ['key' => 'keluar', 'label' => 'Total Keluar', 'type' => 'int'],
            ],
            'rows' => $rows,
            'summary' => [
                'Ditampilkan' => 'Top '.$f['limit'],
                'Total Keluar (Top)' => self::int($rows->sum('keluar')),
            ],
        ];
    }

    private static function selisih(array $f): array
    {
        $rows = self::barangs($f, false)->map(fn (Barang $b) => [
            'id' => $b->id,
            'kode_barang' => $b->kode_barang,
            'nama_barang' => $b->nama_barang,
            'kategori' => $b->kategori,
            'stok_sistem' => $b->stok,
            'stok_fisik' => $b->stok_fisik,
            'selisih' => $b->stok_fisik === null ? null : $b->stok_fisik - $b->stok,
            'dicek' => $b->stok_fisik_at?->format('d/m/Y H:i'),
        ])->values();

        $checked = $rows->whereNotNull('selisih');

        return [
            'columns' => [
                ['key' => 'kode_barang', 'label' => 'SKU', 'type' => 'text'],
                ['key' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text'],
                ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'text'],
                ['key' => 'stok_sistem', 'label' => 'Stok Sistem', 'type' => 'int'],
                ['key' => 'stok_fisik', 'label' => 'Stok Fisik', 'type' => 'int'],
                ['key' => 'selisih', 'label' => 'Selisih (Fisik - Sistem)', 'type' => 'signed'],
                ['key' => 'dicek', 'label' => 'Terakhir Dicek', 'type' => 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                'Barang Sudah Dicek' => $checked->count().' / '.$rows->count(),
                'Barang Selisih' => (string) $checked->where('selisih', '!=', 0)->count(),
                'Total Selisih' => self::signed((int) $checked->sum('selisih')),
            ],
        ];
    }

    public static function format(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return match ($type) {
            'int' => self::int($value),
            'signed' => self::signed((int) $value),
            default => (string) $value,
        };
    }

    private static function int(int|float $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }

    private static function signed(int $value): string
    {
        return ($value > 0 ? '+' : '').number_format($value, 0, ',', '.');
    }
}
