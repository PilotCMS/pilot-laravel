<?php

namespace Pilot\Laravel\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Pilot\Laravel\Models\Content;
use Pilot\Laravel\Models\Space;

class ContentQuery
{
    protected Builder $query;

    protected string|int|Space|null $space = null;

    public function __construct()
    {
        $this->query = Content::on(config('pilot.connection'))->where('type', 'page');
    }

    public function onConnection(string $connection): self
    {
        $this->query->getModel()->setConnection($connection);
        $this->query->getQuery()->connection = $this->query->getModel()->getConnection();
        $this->query->getQuery()->grammar = $this->query->getModel()->getConnection()->getQueryGrammar();
        $this->query->getQuery()->processor = $this->query->getModel()->getConnection()->getPostProcessor();

        return $this;
    }

    public function space(string|int|Space $space): self
    {
        return $this->inSpace($space);
    }

    public function inSpace(string|int|Space $space): self
    {
        $this->space = $space;

        return $this;
    }

    protected function applySpace(Builder $query, string|int|Space $space): void
    {
        if ($space instanceof Space) {
            $query->where('space_id', $space->id);

            return;
        }

        if (is_int($space)) {
            $query->where('space_id', $space);

            return;
        }

        $query->whereHas('space', fn (Builder $query) => $query->where('slug', $space));
    }

    public function slug(string $slug): self
    {
        $this->query->where('slug', trim($slug, '/'));

        return $this;
    }

    public function type(string $contentType): self
    {
        $this->query->whereHas('contentType', fn (Builder $query) => $query->where('key', $contentType));

        return $this;
    }

    public function published(): self
    {
        $this->query
            ->where('status', 'published')
            ->whereNotNull('published_at');

        return $this;
    }

    public function draft(): self
    {
        return $this;
    }

    public function whenPreviewing(): self
    {
        if (app()->bound('pilot.previewing') && app('pilot.previewing') === true) {
            return $this;
        }

        return $this->published();
    }

    public function withBlocks(): self
    {
        $this->query->with([
            'contentType',
            'blocks' => fn ($query) => $query->whereNull('parent_block_id')->orderBy('position'),
            'blocks.children',
        ]);

        return $this;
    }

    /** An empty tag selection deliberately matches no content. */
    public function whereAnyTag(string|array $tags): self
    {
        $tags = is_array($tags) ? $tags : explode(',', $tags);
        $tags = array_values(array_unique(array_filter(array_map('trim', $tags), fn ($tag) => $tag !== '')));
        $this->query->where(function (Builder $query) use ($tags): void {
            $query->whereRaw('1 = 0');
            foreach ($tags as $tag) {
                $query->orWhereJsonContains('tags', $tag);
            }
        });

        return $this;
    }

    /** Match a section and its descendants without treating slug characters as SQL wildcards. */
    public function inFolder(string $folder): self
    {
        $folder = trim($folder, '/');
        if ($folder === '') {
            return $this;
        }
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $folder);
        $this->query->where(fn (Builder $query) => $query
            ->where('slug', $folder)->orWhereRaw("slug LIKE ? ESCAPE '!'", [$escaped.'/%']));

        return $this;
    }

    public function latest(string $column = 'published_at'): self
    {
        $this->query->latest($column);

        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $this->query->orderBy($column, $direction);

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->query->limit($limit);

        return $this;
    }

    public function get(array $columns = ['*']): Collection
    {
        return $this->builder()->get($columns);
    }

    public function paginate(?int $perPage = null, array $columns = ['*'], string $pageName = 'page', ?int $page = null): LengthAwarePaginator
    {
        return $this->builder()->paginate($perPage, $columns, $pageName, $page);
    }

    public function builder(): Builder
    {
        $query = clone $this->query;
        $space = $this->space ?? config('pilot.default_space');

        if ($space !== null && $space !== '') {
            $this->applySpace($query, $space);
        }

        return $query;
    }

    public function first(): ?Content
    {
        return $this->builder()->first();
    }

    public function firstOrFail(): Content
    {
        return $this->builder()->firstOrFail();
    }
}
