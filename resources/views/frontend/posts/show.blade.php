@extends('layouts.master')

@section('title', ($post->seo_title ?: $post->name).' | '.$siteSettings->site_name)
@section('meta_description', $metaDescription)
@section('meta_keywords', $post->seo_keywords ?: '')
@section('og_type', 'article')
@if ($post->cover_url)
@section('og_image', $post->cover_url)
@endif
@section('body_class', 'blog-page blog-detail-page')

@section('structured_data')
<script type="application/ld+json">{!! $structuredData !!}</script>
@endsection

@push('page_styles')
    <link rel="stylesheet" href="@versioned('css/blog.css')">
@endpush

@section('breadcrumb')
    <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Trang chủ</a></li><li class="breadcrumb-item"><a href="{{ route('posts.index') }}">Cẩm nang du lịch</a></li><li class="breadcrumb-item active" aria-current="page">{{ $post->name }}</li></ol></nav>
@endsection

@section('content')

    <div class="breadcrumb-bar"><div class="container">@yield('breadcrumb')</div></div>

    <section class="section-space post-detail-section">
        <div class="container">
            <div class="row g-4 g-xl-5 align-items-start">
                <div class="col-lg-9">
                    <article class="post-detail">
                        <header class="post-detail-heading">
                            <span class="section-eyebrow">{{ $post->category?->name ?: 'Cẩm nang du lịch' }}</span>
                            <h1>{{ $post->name }}</h1>
                            <div class="post-detail-meta">
                                @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}"><i class="bi bi-calendar3"></i>{{ $post->published_at->format('d/m/Y') }}</time>@endif
                                @if ($post->author)<span><i class="bi bi-person"></i>{{ $post->author->name }}</span>@endif
                            </div>
                            @if ($post->summary)<p>{{ $post->summary }}</p>@endif
                        </header>

                        @if ($post->cover_url)<figure class="post-detail-cover"><img src="{{ $post->cover_url }}" alt="{{ $post->name }}"></figure>@endif

                    <div class="post-detail-content">{!! $contentHtml !!}</div>

                    @if ($postFaqs !== [])
                        <section class="post-faqs mt-4" aria-label="Câu hỏi thường gặp">
                            <h2>Câu hỏi thường gặp</h2>
                            <div class="post-faq-list">
                                @foreach ($postFaqs as $faqItem)
                                    @php
                                        $faqQ = trim((string) ($faqItem['q'] ?? $faqItem['question'] ?? ''));
                                        $faqA = (string) ($faqItem['a'] ?? $faqItem['answer'] ?? '');
                                    @endphp
                                    @if ($faqQ !== '' && $faqA !== '')
                                        <details class="border rounded p-3 mb-2">
                                            <summary class="fw-semibold">{{ $faqQ }}</summary>
                                            <div class="mt-2">{!! $faqA !!}</div>
                                        </details>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endif

                        <div class="post-detail-actions">
                            <a class="btn btn-outline-brand" href="{{ route('posts.index') }}"><i class="bi bi-arrow-left"></i>Quay lại cẩm nang</a>
                            <a class="btn btn-brand" href="{{ route('contact') }}">Nhận tư vấn hành trình</a>
                        </div>
                    </article>

                    @if ($relatedPosts->isNotEmpty())
                        <section class="post-related-inline">
                            <div class="section-heading d-flex align-items-end justify-content-between gap-3">
                                <div><span class="section-eyebrow">Đọc thêm</span><h2 class="section-title">Bài viết liên quan</h2></div>
                                <a class="section-more" href="{{ route('posts.index') }}">Xem tất cả <i class="bi bi-arrow-up-right"></i></a>
                            </div>
                            <div class="row g-4">
                                @foreach ($relatedPosts as $relatedPost)

                                    <div class="col-md-4"><article class="blog-card"><a class="blog-card-image" href="{{ route('posts.show', $relatedPost) }}">@if ($relatedPost->cover_url)<img src="{{ $relatedPost->cover_url }}" alt="{{ $relatedPost->name }}" loading="lazy">@else<span><i class="bi bi-journal-richtext"></i></span>@endif</a><div class="blog-card-body"><div class="blog-card-meta"><span>{{ $relatedPost->category?->name ?: 'Cẩm nang' }}</span>@if ($relatedPost->published_at)<time datetime="{{ $relatedPost->published_at->toDateString() }}">{{ $relatedPost->published_at->format('d/m/Y') }}</time>@endif</div><h3><a href="{{ route('posts.show', $relatedPost) }}">{{ $relatedPost->name }}</a></h3><a class="blog-card-more" href="{{ route('posts.show', $relatedPost) }}">Đọc bài viết <i class="bi bi-arrow-up-right"></i></a></div></article></div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>

                <aside class="col-lg-3">
                    <div class="post-sidebar">
                        @if ($sidebarCategories->isNotEmpty())
                            <section class="post-sidebar-card">
                                <h2>Chủ đề cẩm nang</h2>
                                <nav class="post-sidebar-topics" aria-label="Chủ đề cẩm nang">
                                    @foreach ($sidebarCategories as $category)
                                        <a href="{{ route('posts.index', ['category' => $category->slug]) }}"><span>{{ $category->name }}</span><small>{{ $category->posts_count }}</small></a>
                                    @endforeach
                                </nav>
                            </section>
                        @endif

                        @if ($sidebarPosts->isNotEmpty())
                            <section class="post-sidebar-card">
                                <h2>Bài viết mới</h2>
                                <div class="post-sidebar-list">
                                    @foreach ($sidebarPosts as $sidebarPost)

                                        <a class="post-sidebar-item" href="{{ route('posts.show', $sidebarPost) }}">
                                            @if ($sidebarPost->cover_url)<img src="{{ $sidebarPost->cover_url }}" alt="" loading="lazy">@endif
                                            <span><strong>{{ $sidebarPost->name }}</strong>@if ($sidebarPost->published_at)<small>{{ $sidebarPost->published_at->format('d/m/Y') }}</small>@endif</span>
                                        </a>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                        <section class="post-sidebar-cta">
                            <span class="section-eyebrow">HG đồng hành</span>
                            <h2>Cần tư vấn cho hành trình của bạn?</h2>
                            <p>Liên hệ HG để nhận gợi ý phù hợp cùng thông tin tour rõ ràng.</p>
                            @if ($siteLinks['phone_href'])
                                <a class="btn btn-brand w-100" href="{{ $siteLinks['phone_href'] }}">Gọi HG tư vấn</a>
                            @else
                                <a class="btn btn-brand w-100" href="{{ route('contact') }}">Liên hệ HG</a>
                            @endif
                        </section>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
