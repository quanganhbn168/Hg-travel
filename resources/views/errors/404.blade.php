@extends('layouts.master')

@section('robots', 'noindex, nofollow')
@section('title', 'Không tìm thấy trang | '.(($siteSettings->site_name ?? null) ?: config('app.name', 'HG Trip')))
@section('meta_description', 'Trang bạn tìm kiếm không tồn tại, đã được di chuyển hoặc tạm ngừng hiển thị.')
@section('body_class', 'error-404-page')

@section('content')
    <section class="page-banner" style="--page-banner-image: url('{{ $siteAssets['page_banner'] ?? asset('images/page-banner-coast-v1.png') }}');">
        <div class="container text-center">
            <span class="section-eyebrow section-eyebrow-light">Lỗi 404</span>
            <h1>Trang không tồn tại hoặc đã được di chuyển</h1>
            <p>Đường dẫn bạn truy cập hiện không còn khả dụng. Bạn có thể quay về trang chủ hoặc khám phá các hành trình đang mở tại HG Trip.</p>
        </div>
    </section>

    <section class="section-space">
        <div class="container text-center">
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a class="btn btn-brand" href="{{ route('home') }}"><i class="bi bi-house-door me-2"></i>Về trang chủ</a>
                <a class="btn btn-outline-brand" href="{{ route('tours.index') }}"><i class="bi bi-compass me-2"></i>Xem tất cả tour</a>
                <a class="btn btn-outline-secondary" href="{{ route('contact') }}"><i class="bi bi-envelope me-2"></i>Liên hệ tư vấn</a>
            </div>
        </div>
    </section>
@endsection
