<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $dir ?? 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('survey.title') }}</title>
    <style>
        body { font-family: Vazirmatn, Tahoma, sans-serif; max-width: 480px; margin: 2rem auto; padding: 0 1rem; color: #1f2937; }
        .stars button { font-size: 2rem; background: none; border: none; cursor: pointer; }
        textarea { width: 100%; min-height: 120px; padding: .75rem; border: 1px solid #d1d5db; border-radius: .5rem; }
        [type=submit] { background: #0d9488; color: #fff; border: none; padding: .75rem 2rem; border-radius: .5rem; font-size: 1rem; margin-top: 1rem; }
    </style>
</head>
<body>
    <h1>{{ __('survey.title') }}</h1>
    <p>{{ __('survey.rating_question') }}</p>

    <form method="POST" action="{{ url()->current() }}">
        @csrf
        <div class="stars">
            @for ($i = 1; $i <= 5; $i++)
                <button type="button" onclick="document.getElementById('rating').value={{ $i }}; highlight({{ $i }})" id="star-{{ $i }}">☆</button>
            @endfor
        </div>
        <input type="hidden" name="rating" id="rating" required>
        <textarea name="feedback_text" placeholder="{{ __('survey.feedback_placeholder') }}"></textarea>
        <button type="submit">{{ __('survey.submit') }}</button>
    </form>

    <script>
        function highlight(n) {
            for (let i = 1; i <= 5; i++)
                document.getElementById('star-' + i).textContent = i <= n ? '★' : '☆';
        }
    </script>
</body>
</html>
