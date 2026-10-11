<?php

namespace Pilot\Laravel\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Pilot\Laravel\Models\Asset;

class PilotManager
{
    public function __construct(
        protected Application $app,
    ) {}

    public function content(): ContentQuery
    {
        return new ContentQuery;
    }

    public function assets(): Builder
    {
        $query = Asset::on(config('pilot.connection'));
        $space = config('pilot.default_space');

        return $space === null ? $query : $query->whereHas('space', fn ($query) => $query->where('slug', $space));
    }

    public function renderer(): ContentRenderer
    {
        return $this->app->make(ContentRenderer::class);
    }

    public function previewUrl(): PreviewUrl
    {
        return $this->app->make(PreviewUrl::class);
    }
}
