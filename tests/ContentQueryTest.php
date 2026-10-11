<?php

namespace Pilot\Laravel\Tests;

use Illuminate\Support\Facades\DB;
use Pilot\Laravel\Facades\Pilot;

class ContentQueryTest extends TestCase
{
    public function test_it_uses_the_configured_connection_without_changing_the_application_default(): void
    {
        config()->set('database.connections.pilot', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        config()->set('pilot.connection', 'pilot');
        config()->set('pilot.default_space', null);
        $default = DB::getDefaultConnection();
        DB::connection('pilot')->getSchemaBuilder()->create('contents', function ($table): void {
            $table->id();
            $table->string('type');
            $table->string('slug');
            $table->string('status');
            $table->timestamp('published_at')->nullable();
        });
        DB::connection('pilot')->table('contents')->insert(['type' => 'page', 'slug' => 'home', 'status' => 'published', 'published_at' => now()]);

        $this->assertSame('home', Pilot::content()->slug('home')->whenPreviewing()->firstOrFail()->slug);
        $this->assertSame($default, DB::getDefaultConnection());
    }

    public function test_an_explicit_connection_overrides_the_configured_connection(): void
    {
        config()->set('database.connections.alternate', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        config()->set('pilot.connection', null);
        config()->set('pilot.default_space', null);
        $query = Pilot::content()->slug('home')->onConnection('alternate')->builder();

        $this->assertSame('alternate', $query->getModel()->getConnectionName());
        $this->assertSame('alternate', $query->getQuery()->getConnection()->getName());
        $this->assertSame(['page', 'home'], $query->getBindings());
    }
}
