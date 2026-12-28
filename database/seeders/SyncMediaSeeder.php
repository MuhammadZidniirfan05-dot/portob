<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class SyncMediaSeeder extends Seeder
{
    public function run(): void
    {
        Profile::query()
            ->where('id', 1)
            ->whereNull('hero_image_path')
            ->update(['hero_image_path' => 'profiles/bambang-supradono-hero.webp']);

        Profile::query()
            ->where('id', 1)
            ->whereNull('profile_photo_path')
            ->update(['profile_photo_path' => 'profiles/bambang-supradono-profile.webp']);

        $testimonialPhotos = [
            'Budi Santoso' => 'testimonials/budi-santoso.webp',
            'Siti Aminah' => 'testimonials/siti-aminah.webp',
            'Hendra Wijaya' => 'testimonials/hendra-wijaya.webp',
        ];

        foreach ($testimonialPhotos as $name => $path) {
            Testimonial::query()
                ->where('name', $name)
                ->whereNull('photo_path')
                ->update(['photo_path' => $path]);
        }
    }
}
