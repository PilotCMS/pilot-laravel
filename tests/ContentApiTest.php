<?php

namespace Pilot\Laravel\Tests;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Pilot\Laravel\Facades\Pilot;
use Pilot\Laravel\Models\Content;
use Pilot\Laravel\Support\BlockPayload;
use Pilot\Laravel\Support\ContentPayload;

class ContentApiTest extends TestCase
{
    public function test_fluent_filters_preserve_eloquent_models_and_pagination(): void
    {
        config(['pilot.default_space' => null]);
        DB::getSchemaBuilder()->create('contents', function ($table): void {
            $table->id();
            $table->string('type');
            $table->string('slug');
            $table->string('status');
            $table->timestamp('published_at')->nullable();
            $table->json('tags');
        });
        foreach (['trips_%/first', 'trips_%/second', 'tripsXX/other'] as $index => $slug) {
            DB::table('contents')->insert(['type' => 'page', 'slug' => $slug, 'status' => 'published', 'published_at' => '2026-10-01', 'tags' => json_encode(['hiking'])]);
        }
        DB::table('contents')->insert(['type' => 'page', 'slug' => 'trips_%/draft', 'status' => 'draft', 'tags' => '[]']);
        $query = Pilot::content()->whenPreviewing()->inFolder('trips_%')->whereAnyTag(' hiking, hiking ')->latest()->orderBy('id');
        $this->assertInstanceOf(Collection::class, $query->get());
        $this->assertSame(['trips_%/first', 'trips_%/second'], $query->get()->pluck('slug')->all());
        $this->assertSame(2, $query->paginate(1)->total());
        $this->assertSame('trips_%/second', $query->paginate(1, ['*'], 'page', 2)->first()->slug);
        $this->assertSame(0, Pilot::content()->whereAnyTag([])->get()->count());
        $this->assertSame(1, $query->limit(1)->get()->count());
    }

    public function test_payloads_expose_fields_and_named_slots(): void
    {
        $payload = ContentPayload::fromArray(['id' => 1, 'slug' => 'home', 'meta' => ['fields' => ['seo' => ['title' => 'Montana']]], 'blocks' => [
            ['component' => 'heading', 'data' => ['label' => 'Body']],
            ['component' => 'menu', 'data' => ['_pilot_slot' => 'header_menu']],
        ]], 'en');
        $this->assertSame('Montana', $payload->field('seo.title'));
        $this->assertSame('fallback', $payload->field('missing', 'fallback'));
        $this->assertSame('heading', $payload->blocksInSlot()->first()->component);
        $this->assertInstanceOf(BlockPayload::class, $payload->blocksInSlot('header_menu')->first());
        $this->assertCount(0, $payload->blocksInSlot('missing'));
    }

    public function test_model_payloads_include_native_tags_and_modification_time(): void
    {
        $model = new Content([
            'id' => 1, 'slug' => 'home', 'name' => 'Home', 'type' => 'page', 'status' => 'published',
            'tags' => ['hiking'], 'updated_at' => '2026-10-01 12:00:00', 'meta' => [],
        ]);
        $model->setRelation('contentType', null);
        $model->setRelation('blocks', collect());
        $payload = ContentPayload::fromModel($model, 'en');
        $this->assertSame(['hiking'], $payload->meta['tags']);
        $this->assertSame('2026-10-01T12:00:00+00:00', $payload->meta['updated_at']);
    }
}
