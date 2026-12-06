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
            ->assertSee('images/brand/logo-mark-1x.png')
            ->assertSee('alt="KONEKTA"', false)
            ->assertSee('images/brand/social-card.png')
            ->assertSee('og:image')
            ->assertSee('twitter:card');
    }

    public function test_brand_icon_assets_exist_for_email_favicon_and_touch_devices(): void
    {
        foreach ([
            public_path('images/brand/logo-mark-original.png'),
            public_path('images/brand/logo-mark.png'),
            public_path('images/brand/logo-mark-1x.png'),
            public_path('images/brand/logo-mark-2x.png'),
            public_path('images/brand/logo-mark-3x.png'),
            public_path('images/brand/social-card.png'),
            public_path('images/brand/apple-touch-icon.png'),
            public_path('favicon.ico'),
            public_path('apple-touch-icon.png'),
        ] as $asset) {
            $this->assertFileExists($asset);
        }

        $this->assertSame(
            'ca3472174f1e81619f948096a707199da00f5efa205665d95d5a55333c98dfaa',
            hash_file('sha256', public_path('images/brand/logo-mark-original.png')),
        );
    }
}
