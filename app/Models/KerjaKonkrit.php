<?php

namespace App\Models;

use App\Services\HtmlSanitizerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KerjaKonkrit extends Model
{
    use HasFactory;

    protected $table = 'kerja_konkrit';

    protected static function booted(): void
    {
        static::saving(function (KerjaKonkrit $record): void {
            if ($record->isDirty('content') && filled($record->content)) {
                $record->content = app(HtmlSanitizerService::class)->sanitize($record->content);
            }
        });
    }

    protected $fillable = [
        'title',
        'slug',
        'category',
        'summary',
        'content',
        'image_path',
        'social_caption',
        'auto_post_fb',
        'auto_post_ig',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'auto_post_fb' => 'boolean',
            'auto_post_ig' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function socialMediaPosts(): HasMany
    {
        return $this->hasMany(SocialMediaPost::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->orderByDesc('published_at')
            ->latest();
    }
}
