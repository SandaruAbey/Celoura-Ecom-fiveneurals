<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class StorefrontLayoutTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    public function test_customer_pages_load_none_of_the_old_files(): void
    {
        foreach (['/', '/search', '/about', '/contact', '/login', '/no-such-page'] as $page) {
            $this->get($page)
                ->assertDontSee('font-awesome', false)
                ->assertDontSee('forntend.css', false)
                ->assertDontSee('fa-', false)
                ->assertSee('assets/css/storefront.css', false);
        }
    }

    public function test_the_ai_chat_is_off_the_page_unless_its_address_is_set(): void
    {
        config(['services.ai_chat.url' => null]);
        $this->get('/')->assertDontSee('aiChatToggle', false)->assertDontSee('localhost:8080', false);

        config(['services.ai_chat.url' => 'https://chat.example.com']);
        $this->get('/')->assertSee('aiChatToggle', false)->assertSee('https:\/\/chat.example.com', false);
    }

    public function test_the_search_suggestions_script_treats_names_as_text(): void
    {
        $this->get('/')->assertSee('${safe(item.name)}', false)->assertDontSee('${item.name}', false);
    }
}
