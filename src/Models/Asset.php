<?php

namespace Pilot\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pilot\Laravel\Support\AssetUrl;

class Asset extends Model
{
    protected $guarded = [];

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function imageUrl(int $width, int $height, array $options = []): string
    {
        $sourceVersion = $this->checksum ?: implode('|', [$this->path, $this->size, $this->width, $this->height]);
        $version = substr(hash('sha256', implode('|', [
            $sourceVersion,
            (float) ($this->focal_x ?? 50),
            (float) ($this->focal_y ?? 50),
        ])), 0, 16);

        return app(AssetUrl::class)->image('/assets/'.$this->getKey().'/'.rawurlencode($this->filename).'?v='.$version, $width, $height, $options);
    }
}
