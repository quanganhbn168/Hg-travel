<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ContactSubmission;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Post;
use App\Models\Slug;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourImage;
use App\Models\TourInclusion;
use App\Models\TourItinerary;
use App\Models\TourReview;
use App\Models\TourSchedule;
use App\Services\RobotsFileService;
use App\Services\SitemapService;
use Database\Seeders\DatabaseSeeder;
use WebAppBacNinh\LaunchStandard\Profiles\TourTravelStandard;
use WebAppBacNinh\LaunchStandard\Testing\BaseWebsiteStandardTestCase;

/**
 * Cong kiem dinh cung 2 tang (Base Website + Tour & Travel) cho du an HG Trip.
 * Khong sua, xoa hay bo qua bat ky test_* nao ke thua tu Launch Standard.
 */
class LaunchStandardTest extends BaseWebsiteStandardTestCase
{
    use TourTravelStandard;

    private Tour $pricedTour;

    private Tour $contactOnlyTour;

    private Destination $activeDestination;

    private Destination $inactiveDestination;

    private TourCategory $activeCategory;

    private Post $samplePost;

    private Page $staticPage;

    protected function seedStandardFixture(): void
    {
        config([
            'app.url' => 'https://hgtrip.test',
            'settings.cache.enabled' => false,
        ]);

        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();

        // Bo sung seo_description rieng biet cho bai viet seed (tranh trung summary mau trong PostSeeder).
        Post::query()->get()->each(function (Post $post): void {
            $post->update([
                'seo_description' => "Kinh nghiệm thực tế và hướng dẫn chi tiết về {$post->name} được đội ngũ HG Trip tổng hợp cho hành trình trọn vẹn.",
            ]);
        });
        $this->samplePost = Post::query()->firstOrFail();

        $this->activeCategory = TourCategory::query()->where('slug', 'tour-kham-pha')->firstOrFail();
        $this->activeDestination = Destination::query()->where('slug', 'phap')->firstOrFail();
        $this->activeDestination->update(['landing_enabled' => true, 'is_active' => true]);

        $this->inactiveDestination = Destination::create([
            'name' => 'Điểm đến tạm tắt',
            'slug' => 'diem-den-tam-tat',
            'type' => 'country',
            'market' => 'international',
            'is_active' => false,
            'landing_enabled' => false,
        ]);

        $this->pricedTour = Tour::create([
            'code' => 'HG-EU-10N9D',
            'name' => 'Tour Pháp Thụy Sĩ Ý 10N9Đ',
            'slug' => 'tour-phap-thuy-si-y-10n9d',
            'summary' => 'Hành trình khám phá ba quốc gia châu Âu nổi bật cùng hướng dẫn viên HG Trip suốt tuyến.',
            'description' => '<p>Khám phá <strong>Paris</strong>, Lucerne và Rome với khách sạn 4 sao trung tâm.</p>',
            'duration_days' => 10,
            'duration_nights' => 9,
            'transport' => 'Vietnam Airlines',
            'starting_price' => 68900000,
            'currency' => 'VND',
            'max_guests' => 25,
            'status' => 'published',
            'is_active' => true,
            'is_featured' => true,
            'booking_open' => true,
            'published_at' => now()->subDays(5),
        ]);
        $this->pricedTour->categories()->sync([$this->activeCategory->id => ['sort_order' => 1]]);
        $this->pricedTour->destinations()->sync([$this->activeDestination->id => ['sort_order' => 1]]);

        TourImage::create([
            'tour_id' => $this->pricedTour->id,
            'path' => 'images/image_share.png',
            'alt_text' => 'Tour Pháp Thụy Sĩ Ý 10N9Đ cùng HG Trip',
            'is_cover' => true,
            'sort_order' => 1,
        ]);

        TourItinerary::create([
            'tour_id' => $this->pricedTour->id,
            'day_number' => 1,
            'title' => 'Hà Nội – Paris',
            'description' => '<h1>Khởi hành từ Nội Bài</h1><p>Đáp sân bay Charles de Gaulle và nhận phòng khách sạn.</p>',
            'meals' => 'Tối trên máy bay',
            'accommodation' => 'Khách sạn 4 sao Paris',
        ]);
        TourInclusion::create([
            'tour_id' => $this->pricedTour->id,
            'type' => 'included',
            'content' => 'Vé máy bay khứ hồi và khách sạn 4 sao tiêu chuẩn.',
        ]);
        TourSchedule::create([
            'tour_id' => $this->pricedTour->id,
            'departure_date' => now()->addDays(20)->toDateString(),
            'return_date' => now()->addDays(29)->toDateString(),
            'price' => 68900000,
            'sale_price' => 65900000,
            'seats_total' => 20,
            'seats_reserved' => 4,
            'status' => 'open',
        ]);
        TourReview::create([
            'tour_id' => $this->pricedTour->id,
            'rating' => 5,
            'title' => 'Dịch vụ rất chỉn chu',
            'content' => 'Lịch trình hợp lý, hướng dẫn viên nhiệt tình và hỗ trợ đoàn chu đáo.',
            'status' => 'approved',
        ]);

        Slug::updateOrCreate([
            'slug' => $this->pricedTour->slug,
            'locale' => 'vi',
        ], [
            'sluggable_type' => Tour::class,
            'sluggable_id' => $this->pricedTour->id,
        ]);

        Slug::updateOrCreate([
            'slug' => $this->activeCategory->slug,
            'locale' => 'vi',
        ], [
            'sluggable_type' => TourCategory::class,
            'sluggable_id' => $this->activeCategory->id,
        ]);

        $this->contactOnlyTour = Tour::create([
            'code' => 'HG-VIP-CUSTOM',
            'name' => 'Tour Thiết Kế Riêng Theo Yêu Cầu',
            'slug' => 'tour-thiet-ke-rieng-theo-yeu-cau',
            'summary' => 'Hành trình cá nhân hóa lịch trình, lưu trú và phương tiện theo yêu cầu riêng của đoàn.',
            'description' => '<p>Thiết kế riêng cho gia đình hoặc doanh nghiệp theo ngân sách linh hoạt.</p>',
            'duration_days' => 5,
            'duration_nights' => 4,
            'transport' => 'Theo yêu cầu',
            'starting_price' => 0,
            'currency' => 'VND',
            'status' => 'published',
            'is_active' => true,
            'booking_open' => true,
            'published_at' => now()->subDays(4),
        ]);
        $this->contactOnlyTour->categories()->sync([$this->activeCategory->id => ['sort_order' => 1]]);
        $this->contactOnlyTour->destinations()->sync([$this->activeDestination->id => ['sort_order' => 1]]);

        // Seed them 8 tour de /tours?page=2 co du lieu phan trang (9 tour/trang).
        for ($i = 1; $i <= 8; $i++) {
            $extra = Tour::create([
                'code' => "HG-SAMPLE-{$i}",
                'name' => "Hành Trình Khám Phá Châu Âu Số {$i}",
                'slug' => "hanh-trinh-kham-pha-chau-au-so-{$i}",
                'summary' => "Gợi ý hành trình số {$i} khám phá châu Âu với lịch trình cân bằng và dịch vụ tiêu chuẩn HG Trip.",
                'duration_days' => 6,
                'duration_nights' => 5,
                'starting_price' => 35000000 + ($i * 1000000),
                'currency' => 'VND',
                'status' => 'published',
                'is_active' => true,
                'booking_open' => true,
                'published_at' => now()->subDays($i + 5),
            ]);
            $extra->categories()->sync([$this->activeCategory->id => ['sort_order' => 1]]);
            $extra->destinations()->sync([$this->activeDestination->id => ['sort_order' => 1]]);
        }

        $this->staticPage = Page::create([
            'template' => 'default',
            'name' => 'Chính sách bảo mật thông tin',
            'slug' => 'chinh-sach-bao-mat',
            'sub_title' => 'Quy định bảo mật dữ liệu khách hàng khi đặt tour và tư vấn tại HG Trip.',
            'content' => '<p>HG Trip cam kết bảo mật tuyệt đối thông tin cá nhân và hồ sơ visa của quý khách hàng.</p>',
            'seo_description' => 'Chính sách bảo mật thông tin cá nhân và dữ liệu đặt tour của khách hàng tại HG Trip.',
            'is_active' => true,
            'published_at' => now()->subDay(),
        ]);
    }

    protected function sitemapXmlContent(): string
    {
        return app(SitemapService::class)->build()->render();
    }

    protected function robotsTxtContent(): string
    {
        return app(RobotsFileService::class)->defaults();
    }

    protected function forms(): array
    {
        return [
            'contact.store' => [
                'url' => route('contact.store'),
                'data' => [
                    'name' => 'Khách kiểm thử SEO',
                    'email' => 'khach-seo@example.test',
                    'phone' => '0901234567',
                    'subject' => 'Tư vấn tour',
                    'message' => 'Cần tư vấn lịch trình tour châu Âu tháng 10.',
                ],
                'required' => ['name', 'email', 'message'],
                'invalid' => ['email' => 'email-sai-dinh-dang'],
                'count_records' => static fn (): int => ContactSubmission::query()->count(),
            ],
            'booking.store' => [
                'url' => route('booking.store'),
                'data' => [
                    'source' => 'booking_page',
                    'tour_id' => $this->pricedTour->id,
                    'customer_name' => 'Khách đặt tour thử',
                    'customer_email' => 'booking-seo@example.test',
                    'customer_phone' => '0909876543',
                    'adults' => 2,
                    'children' => 0,
                ],
                'required' => ['customer_name', 'customer_email', 'customer_phone'],
                'invalid' => ['customer_email' => 'khong-phai-email'],
                'count_records' => static fn (): int => Booking::query()->count(),
            ],
        ];
    }

    protected function filterUrls(): array
    {
        return [
            ['url' => '/tours?q=phap', 'expected_canonical_path' => '/tours'],
            ['url' => '/tours?duration=4-7&budget=over-10&sort=price_asc', 'expected_canonical_path' => '/tours'],
            ['url' => '/tours?scope=international', 'expected_canonical_path' => '/tours'],
            ['url' => '/cam-nang?q=visa', 'expected_canonical_path' => '/cam-nang'],
        ];
    }

    protected function aliasRedirectPairs(): array
    {
        return [
            ['from' => '/tour/'.$this->pricedTour->slug, 'to' => '/tours/'.$this->pricedTour->slug],
            ['from' => '/danh-muc-tour/'.$this->activeCategory->slug, 'to' => '/tours/danh-muc/'.$this->activeCategory->slug],
        ];
    }

    protected function paginatedPairs(): array
    {
        return [
            ['page1' => '/tours', 'page2' => '/tours?page=2'],
        ];
    }

    protected function pageSchemaExpectations(): array
    {
        return [
            '/' => ['TravelAgency', 'WebSite', 'WebPage'],
            '/gioi-thieu' => ['AboutPage', 'TravelAgency', 'BreadcrumbList'],
            '/lien-he' => ['ContactPage', 'TravelAgency', 'BreadcrumbList'],
            '/dich-vu' => ['CollectionPage', 'ItemList', 'BreadcrumbList'],
            '/dich-vu/tour-thiet-ke-rieng' => ['Service', 'WebPage', 'BreadcrumbList'],
            '/cam-nang' => ['CollectionPage', 'ItemList', 'BreadcrumbList'],
            '/'.$this->samplePost->slug => ['BlogPosting', 'WebPage', 'BreadcrumbList'],
            '/trang/'.$this->staticPage->slug => ['WebPage', 'BreadcrumbList'],
            '/dat-tour' => ['WebPage', 'BreadcrumbList'],
        ];
    }

    protected function tourStandardConfig(): array
    {
        return [
            'tour_detail_urls' => ['/tours/'.$this->pricedTour->slug],
            'contact_only_tour_url' => '/tours/'.$this->contactOnlyTour->slug,
            'destination_landing_urls' => ['/diem-den/'.$this->activeDestination->slug],
            'inactive_destination_urls' => ['/diem-den/'.$this->inactiveDestination->slug],
            'tour_listing_urls' => [
                '/tours',
                '/tours/danh-muc/'.$this->activeCategory->slug,
            ],
            'booking_with_query_url' => '/dat-tour?tour='.$this->pricedTour->slug,
        ];
    }
}
