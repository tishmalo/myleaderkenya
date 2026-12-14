<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_ship_the_theme_switch(): void
    {
        $response = $this->get(route('news.public'));

        $response->assertOk();
        $response->assertSee("localStorage.getItem('mlk-theme')", false);
        $response->assertSee('html[data-theme="light"]', false);
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee('window.mlkToggleTheme()', false);
    }

    public function test_dark_colours_stay_the_fallback_of_every_light_token(): void
    {
        $response = $this->get(route('news.public'));

        // Page styles keep the dark value as the var() fallback, so the
        // dark theme renders exactly as before when no token is defined.
        $response->assertSee('var(--lt-', false);
        $this->assertDoesNotMatchRegularExpression('/:root\s*\{[^}]*--lt-[\w-]+\s*:/', $response->getContent());
    }
}
