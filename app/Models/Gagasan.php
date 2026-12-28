<?php

namespace App\Models;

use App\Services\HtmlSanitizerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gagasan extends Model
{
    use HasFactory;

    protected $table = 'gagasan';

    protected static function booted(): void
    {
        static::saving(function (Gagasan $record): void {
            if ($record->isDirty('content') && filled($record->content)) {
                $record->content = app(HtmlSanitizerService::class)->sanitize($record->content);
            }
        });
    }

    protected $fillable = [
        'title',
        'slug',
        'topic',
        'excerpt',
        'content',
        'cover_image_path',
        'reading_time_minutes',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'reading_time_minutes' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->orderByDesc('published_at')
            ->latest();
    }
}
