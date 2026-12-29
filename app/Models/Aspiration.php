<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aspiration extends Model
{
    use HasFactory;

    public const STATUS_NEW = 'new';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_RESOLVED = 'resolved';

    protected $fillable = [
        'sender_name',
        'contact',
        'category',
        'subject',
        'message',
        'attachment_path',
        'status',
        'admin_notes',
    ];

    /**
     * @param  Builder<Aspiration>  $query
     * @return Builder<Aspiration>
     */
    public function scopeAnswered(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_RESOLVED)
            ->whereNotNull('admin_notes')
            ->where('admin_notes', '!=', '')
            ->latest('updated_at');
    }
}
