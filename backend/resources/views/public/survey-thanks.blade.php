<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $dir ?? 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('survey.thanks') }}</title>
    <style>
        body { font-family: Vazirmatn, Tahoma, sans-serif; max-width: 480px; margin: 3rem auto; padding: 0 1rem; text-align: center; color: #1f2937; }
        a.review { display: inline-block; background: #0d9488; color: #fff; text-decoration: none; padding: .75rem 2rem; border-radius: .5rem; margin-top: 1rem; }
    </style>
</head>
<body>
    <h1>🙏</h1>
    <p>{{ __('survey.thanks') }}</p>

    {{-- به همه نمایش داده می‌شود — بدون review-gating --}}
    @if (!empty($reviewLink))
        <p>{{ __('survey.review_invite') }}</p>
        <a class="review" href="{{ $reviewLink }}" rel="noopener">{{ __('survey.review_button') }}</a>
    @endif
</body>
</html>
