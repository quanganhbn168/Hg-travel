<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    use RefreshDatabase;

    /** Địa chỉ không khớp route nào thì không qua nhóm "web", nên trang 404 không có $errors. */
    public function test_unknown_address_shows_the_site_404_page(): void
    {
        $this->get('/wp-content/plugins/khong-co/readme.txt')
            ->assertNotFound()
            ->assertSee('Trang không tồn tại hoặc đã được di chuyển')
            ->assertSee('id="tour-card-booking-modal"', false);
    }
}
