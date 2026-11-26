<?php

namespace Database\Seeders;

use App\Models\Barang;
use Illuminate\Database\Seeder;

class BarangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'kode_barang' => 'VDK-ABS-01',
                'nama_barang' => 'Absolut Vodka 700ml',
                'kategori' => 'Spirits',
                'satuan' => 'Botol',
                'stok' => 12,
                'stok_minimum' => 3,
                'lokasi' => 'Gudang Utama',
                'keterangan' => 'Brand: Pernod Ricard',
            ],
            [
                'kode_barang' => 'GIN-BMB-02',
                'nama_barang' => 'Bombay Sapphire Gin 700ml',
                'kategori' => 'Spirits',
                'satuan' => 'Botol',
                'stok' => 8,
                'stok_minimum' => 3,
                'lokasi' => 'Bar Speed Rail',
                'keterangan' => 'Brand: Bacardi Ltd',
            ],
            [
                'kode_barang' => 'RUM-BCD-03',
                'nama_barang' => 'Bacardi Carta Blanca Rum 700ml',
                'kategori' => 'Spirits',
                'satuan' => 'Botol',
                'stok' => 5,
                'stok_minimum' => 3,
                'lokasi' => 'Gudang Utama',
                'keterangan' => 'Brand: Bacardi Ltd',
            ],
            [
                'kode_barang' => 'TEQ-JSC-04',
                'nama_barang' => 'Jose Cuervo Especial Tequila 700ml',
                'kategori' => 'Spirits',
                'satuan' => 'Botol',
                'stok' => 3,
                'stok_minimum' => 4,
                'lokasi' => 'Bar Speed Rail',
                'keterangan' => 'Brand: Becle S.A.',
            ],
            [
                'kode_barang' => 'WSK-JWB-05',
                'nama_barang' => 'Johnnie Walker Black Whisky 700ml',
                'kategori' => 'Spirits',
                'satuan' => 'Botol',
                'stok' => 7,
                'stok_minimum' => 3,
                'lokasi' => 'Back Bar Display',
                'keterangan' => 'Brand: Diageo',
            ],
            [
                'kode_barang' => 'LIQ-CTR-06',
                'nama_barang' => 'Cointreau Triple Sec 700ml',
                'kategori' => 'Liqueur',
                'satuan' => 'Botol',
                'stok' => 2,
                'stok_minimum' => 3,
                'lokasi' => 'Bar Speed Rail',
                'keterangan' => 'Brand: Rémy Cointreau',
            ],
            [
                'kode_barang' => 'LIQ-BLS-07',
                'nama_barang' => 'Bols Blue Curacao 700ml',
                'kategori' => 'Liqueur',
                'satuan' => 'Botol',
                'stok' => 6,
                'stok_minimum' => 3,
                'lokasi' => 'Gudang Utama',
                'keterangan' => 'Brand: Lucas Bols',
            ],
            [
                'kode_barang' => 'LIQ-DSR-08',
                'nama_barang' => 'Disaronno Originale Amaretto 700ml',
                'kategori' => 'Liqueur',
                'satuan' => 'Botol',
                'stok' => 4,
                'stok_minimum' => 3,
                'lokasi' => 'Back Bar Display',
                'keterangan' => 'Brand: Illva Saronno',
            ],
        ];

        foreach ($items as $item) {
            Barang::firstOrCreate(
                ['kode_barang' => $item['kode_barang']],
                $item
            );
        }
    }
}
