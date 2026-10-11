<?php

namespace Pilot\Laravel\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pilot\Laravel\Facades\Pilot;
use Pilot\Laravel\Models\Asset;

class AssetTest extends TestCase
{
    public function test_assets_use_the_configured_connection_and_space(): void
    {
        config(['database.default' => 'testing', 'database.connections.testing' => ['driver' => 'sqlite', 'database' => ':memory:'], 'pilot.connection' => 'testing', 'pilot.default_space' => 'visitmt']);
        Schema::create('spaces', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
        });
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('space_id');
        });
        DB::table('spaces')->insert([['id' => 1, 'slug' => 'visitmt'], ['id' => 2, 'slug' => 'other']]);
        DB::table('assets')->insert([['id' => 42, 'space_id' => 1], ['id' => 43, 'space_id' => 2]]);
        $this->assertSame([42], Pilot::assets()->pluck('id')->all());
    }

    public function test_image_urls_change_when_focal_points_or_source_files_change(): void
    {
        config(['pilot.assets.base_url' => 'https://cms.example.com']);
        $asset = new Asset(['id' => 42, 'filename' => 'hero image.jpg', 'checksum' => 'source-a']);
        $first = $asset->imageUrl(720, 480);
        $this->assertStringStartsWith('https://cms.example.com/assets/42/hero%20image.jpg?v=', $first);
        $asset->focal_x = 20;
        $this->assertNotSame($first, $asset->imageUrl(720, 480));
        $second = $asset->imageUrl(720, 480);
        $asset->checksum = 'source-b';
        $this->assertNotSame($second, $asset->imageUrl(720, 480));
    }
}
