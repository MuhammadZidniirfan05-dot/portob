<?php

namespace App\Models;

use App\Services\HtmlSanitizerService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Profile $profile): void {
            if ($profile->isDirty('biography') && filled($profile->biography)) {
                $profile->biography = app(HtmlSanitizerService::class)->sanitize($profile->biography);
            }
        });
    }

    protected $fillable = [
        'full_name',
        'tagline',
        'hero_summary',
        'hero_image_path',
        'profile_photo_path',
        'biography',
        'vision',
        'missions',
        'track_records',
        'youtube_embed_url',
        'maps_embed_url',
        'contact_email',
        'contact_phone',
    ];

    protected function casts(): array
    {
        return [
            'missions' => 'array',
            'track_records' => 'array',
        ];
    }
}
