<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageSevenBrandAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_uses_the_konekta_logo_and_social_preview_metadata(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('images/brand/logo-mark.svg')
            ->assertSee('images/brand/social-card.png')
            ->assertSee('og:image')
            ->assertSee('twitter:card');
    }

    public function test_brand_icon_assets_exist_for_email_favicon_and_touch_devices(): void
    {
        foreach ([
            public_path('images/brand/logo-mark.svg'),
            public_path('images/brand/logo-mark-simple.svg'),
            public_path('images/brand/logo-mark-hands-source.png'),
            public_path('images/brand/social-card.png'),
            public_path('images/brand/apple-touch-icon.png'),
            public_path('favicon.svg'),
            public_path('favicon.ico'),
            public_path('apple-touch-icon.png'),
        ] as $asset) {
            $this->assertFileExists($asset);
        }
    }
}
