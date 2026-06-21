<?php

namespace Tests\Unit;

use App\Filament\Support\MediaFields;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Tests\TestCase;

class MediaFieldsTest extends TestCase
{
    public function test_preview_url_uses_current_request_host_for_storage_paths(): void
    {
        $this->app->instance('request', Request::create('http://127.0.0.1:8000/admin/articles'));

        $this->assertSame(
            'http://127.0.0.1:8000/storage/articles/cover.jpg',
            MediaFields::previewUrl('articles/cover.jpg'),
        );
    }

    public function test_preview_url_keeps_external_urls(): void
    {
        $url = 'https://example.com/image.jpg';

        $this->assertSame($url, MediaFields::previewUrl($url));
    }

    public function test_media_url_resolves_storage_paths(): void
    {
        $this->assertSame('/storage/articles/cover.jpg', MediaUrl::resolve('articles/cover.jpg'));
    }
}
