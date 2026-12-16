<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Slug;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoBridgeTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'hgtrip-bridge-token-777';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('seo-bridge.token', $this->token);
        config()->set('settings.cache.enabled', false);
        Storage::fake('public_media');
    }

    public function test_uploads_media_creates_draft_post_updates_revisions_and_renders_faqs(): void
    {
        User::factory()->create(['id' => 1, 'is_active' => true]);

        $category = PostCategory::query()->create([
            'name' => 'Cẩm nang du lịch',
            'slug' => 'cam-nang-du-lich',
            'is_active' => true,
        ]);

        $image = UploadedFile::fake()->image('ha-giang-loop.png', 1600, 900);
        $mediaResp = $this->withToken($this->token)
            ->post('/api/seo-bridge/v1/media', [
                'file' => $image,
                'alt' => 'Cung đường đèo Mã Pí Lèng Hà Giang mùa thu',
                'slug' => 'ha-giang-cover',
            ])
            ->assertCreated();

        $path = $mediaResp->json('path');
        $this->assertStringStartsWith('media/seo-bridge/', $path);

        $payload = [
            'bn_code' => 'HG01',
            'slug' => 'kinh-nghiem-du-lich-ha-giang-tu-tuc',
            'category_slug' => 'cam-nang-du-lich',
            'title' => 'Kinh nghiệm du lịch Hà Giang tự túc chi tiết 3 ngày 2 đêm',
            'summary' => 'Tổng hợp lịch trình, điểm check-in và lưu ý di chuyển khi khám phá Hà Giang.',
            'content_html' => str_repeat('<p>Hành trình khám phá cao nguyên đá Đồng Văn và đèo Mã Pí Lèng mang lại nhiều trải nghiệm đáng nhớ. </p>', 5),
            'faqs' => [
                ['q' => 'Nên đi Hà Giang vào tháng mấy đẹp nhất?', 'a' => 'Tháng 9–11 có lúa chín và hoa tam giác mạch, tháng 2–3 có hoa đào hoa mận.'],
            ],
            'featured_media_path' => $path,
            'meta_title' => 'Kinh nghiệm du lịch Hà Giang tự túc 3N2Đ | HGTrip',
            'meta_description' => 'Gợi ý lịch trình du lịch Hà Giang 3 ngày 2 đêm tự túc, đường đi an toàn, điểm nghỉ chân và kinh nghiệm đặt tour cùng HGTrip.',
            'meta_keywords' => 'du lịch hà giang, hgtrip',
            'is_published' => true,
            'qc_audit' => [
                'policy_lock_sha256' => str_repeat('a', 32),
                'article_sha256' => str_repeat('b', 32),
                'challenger_score' => 91,
                'challenger_hard_fails' => 0,
            ],
        ];

        $this->withToken($this->token)
            ->postJson('/api/seo-bridge/v1/posts', $payload)
            ->assertCreated()
            ->assertJsonPath('slug', 'kinh-nghiem-du-lich-ha-giang-tu-tuc')
            ->assertJsonPath('is_published', false);

        /** @var Post $post */
        $post = Post::query()->where('slug', 'kinh-nghiem-du-lich-ha-giang-tu-tuc')->firstOrFail();
        $this->assertFalse((bool) $post->is_active);
        $this->assertSame('Kinh nghiệm du lịch Hà Giang tự túc chi tiết 3 ngày 2 đêm', $post->name);
        $this->assertSame('Nên đi Hà Giang vào tháng mấy đẹp nhất?', $post->faqs[0]['q']);
        $this->assertTrue(Slug::query()->where('slug', 'kinh-nghiem-du-lich-ha-giang-tu-tuc')->exists());

        $this->withToken($this->token)
            ->patchJson('/api/seo-bridge/v1/posts/kinh-nghiem-du-lich-ha-giang-tu-tuc', [
                'change_reason' => 'Bổ sung câu hỏi thường gặp và chuẩn hóa tiêu đề',
                'qc_audit' => [
                    'policy_lock_sha256' => str_repeat('a', 32),
                    'article_sha256' => str_repeat('c', 32),
                    'challenger_score' => 94,
                    'challenger_hard_fails' => 0,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('revisions_count', 1);

        $post->forceFill(['is_active' => true, 'published_at' => now()->subMinute()])->save();

        $this->get('/kinh-nghiem-du-lich-ha-giang-tu-tuc')
            ->assertOk()
            ->assertSee('FAQPage', false)
            ->assertSee('Nên đi Hà Giang vào tháng mấy đẹp nhất?');
    }
}
