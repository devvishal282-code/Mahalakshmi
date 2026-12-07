@php
    [$title, $message] = match ($status) {
        400 => ['Request unavailable', 'We could not process that request. Please check it and try again.'],
        401 => ['Sign in required', 'Please sign in to continue.'],
        403 => ['Access denied', 'You do not have permission to view this page.'],
        404 => ['Page not found', 'The page you are looking for may have moved or no longer exists.'],
        405 => ['Action unavailable', 'That action is not available for this page.'],
        419 => ['Page expired', 'Your session has expired. Refresh the page and try again.'],
        422 => ['Request needs attention', 'Some information could not be processed. Please review it and try again.'],
        429 => ['Please slow down', 'Too many requests were made. Please wait a moment and try again.'],
        503 => ['Temporarily unavailable', 'We are completing a little maintenance. Please try again shortly.'],
        default => ['Something went wrong', 'We could not complete your request right now. Please try again.'],
    };
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $status }} | Mahalakshmi</title>
    @include('partials.favicon')
    <style>
        :root {
            color-scheme: light;
            font-family: Arial, sans-serif;
            background: #fff8ed;
            color: #35131f;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            padding: 24px;
            background:
                radial-gradient(circle at top, rgba(243, 194, 92, 0.22), transparent 38%),
                #fff8ed;
        }

        main {
            width: min(100%, 620px);
            padding: clamp(32px, 7vw, 64px);
            text-align: center;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(128, 17, 53, 0.16);
            border-radius: 24px;
            box-shadow: 0 24px 70px rgba(89, 30, 48, 0.12);
        }

        img {
            width: 88px;
            height: 88px;
            object-fit: contain;
        }

        .status {
            margin: 20px 0 8px;
            color: #9b1d4e;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.18em;
        }

        h1 {
            margin: 0;
            font-family: Georgia, serif;
            font-size: clamp(2rem, 7vw, 3.5rem);
            line-height: 1.05;
        }

        p {
            margin: 18px auto 30px;
            max-width: 440px;
            color: #6e5660;
            line-height: 1.7;
        }

        a {
            display: inline-flex;
            min-height: 46px;
            align-items: center;
            justify-content: center;
            padding: 0 24px;
            color: white;
            font-weight: 700;
            text-decoration: none;
            background: #811329;
            border-radius: 999px;
        }

        a:focus-visible {
            outline: 3px solid #e3ad3f;
            outline-offset: 4px;
        }
    </style>
</head>
<body>
    <main>
        <img src="{{ asset('favicon-512x512.png') }}" alt="Mahalakshmi">
        <div class="status">ERROR {{ $status }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ $isAdminRequest ? url('/admin') : url('/') }}">Return to {{ $isAdminRequest ? 'admin' : 'home' }}</a>
    </main>
</body>
</html>
