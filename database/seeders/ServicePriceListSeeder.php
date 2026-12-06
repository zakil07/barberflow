<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServicePriceListSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'nama' => 'Premium Haircut',
                'deskripsi' => 'Precision haircut with modern styling. Includes consultation, wash, cut, and styling with premium products.',
                'durasi_menit' => 45,
                'harga' => 60000,
                'aktif' => true,
            ],
            [
                'nama' => 'Down Perm',
                'deskripsi' => 'Tames puffy or stubborn hair on the sides to keep it flat and neat. Perfect for a slim and clean look.',
                'durasi_menit' => 120,
                'harga' => 100000,
                'aktif' => true,
            ],
            [
                'nama' => 'Keratin & Smoothing',
                'deskripsi' => 'Straightens frizzy or curly hair, making it look sleek, smooth, and very easy to comb.',
                'durasi_menit' => 150,
                'harga' => 250000,
                'aktif' => true,
            ],
            [
                'nama' => 'Creative Perm',
                'deskripsi' => 'Adds bouncy curls and volume to your hair. Best for a bold, textured, and stylish vibe.',
                'durasi_menit' => 150,
                'harga' => 250000,
                'aktif' => true,
            ],
            [
                'nama' => 'Hairspa',
                'deskripsi' => 'Relaxing treatment that nourishes the scalp and hair, leaving it softer, healthier, and refreshed. Perfect for treating dry, dull hair while enjoying a calming scalp massage.',
                'durasi_menit' => 45,
                'harga' => 30000,
                'aktif' => true,
            ],
            [
                'nama' => 'Black Pore Mask',
                'deskripsi' => 'Removes blackheads, deeply cleanses pores by eliminating excess oil, and gently exfoliates dead skin cells.',
                'durasi_menit' => 30,
                'harga' => 65000,
                'aktif' => true,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['nama' => $service['nama']],
                $service
            );
        }
    }
}