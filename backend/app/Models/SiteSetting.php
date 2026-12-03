<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'site_title',
        'tagline',
        'owner_display_name',
        'story_title',
        'story_body',
        'portrait_path',
        'goal_amount',
        'currency',
        'contact_email',
        'contact_note',
        'privacy_policy',
        'donation_policy',
    ];

    protected function casts(): array
    {
        return [
            'goal_amount' => 'decimal:2',
        ];
    }

    /**
     * Read-only lookup for public GET requests; avoids side-effect DB writes on GET.
     */
    public static function currentForRead(): self
    {
        return self::query()->first() ?? new self([
            'site_title' => 'My Graduation Journey',
            'tagline' => 'A sincere, transparent personal effort to fund essential graduation expenses.',
            'goal_amount' => '30000.00',
            'currency' => 'PHP',
        ]);
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => 1],
            [
                'site_title' => 'My Graduation Journey',
                'tagline' => 'A sincere, transparent personal effort to fund essential graduation expenses.',
                'goal_amount' => '30000.00',
                'currency' => 'PHP',
            ]
        );
    }
}
