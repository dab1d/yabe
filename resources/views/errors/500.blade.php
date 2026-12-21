{{-- TR.02: standalone on purpose, so it still renders when the error comes from the database (the main layout queries it) --}}
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Something went wrong</title>
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    </head>
    <body class="flex min-h-screen flex-col">
        <header class="px-6 py-4">
            <a href="{{ url('/') }}" class="font-serif text-xl">yabe²</a>
        </header>
        <main class="flex-1">
            @include('errors.message', [
                'code' => 500,
                'heading' => 'Something went wrong',
                'text' => 'We could not complete your request. Please try again in a moment.',
            ])
        </main>
    </body>
</html>
