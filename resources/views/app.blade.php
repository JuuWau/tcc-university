<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @include('partials.theme')

    <style>
        html {
            background-color: var(--background, white);
            color-scheme: light;
        }

        html.dark {
            background-color: var(--background, #0f172a);
            color-scheme: dark;
        }
    </style>

    <title inertia>{{ config('app.name', 'Acadent') }}</title>

    <link rel="icon" href="/images/favicon.png" sizes="any">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

    <meta property="og:title" content="Acadent">
    <meta
        property="og:description"
        content="Sistema de gestão para clínicas odontológicas."
    >
    <meta
        property="og:image"
        content="https://www.acadent.com.br/images/favicon.png"
    >
    <meta property="og:url" content="https://www.acadent.com.br">
    <meta property="og:type" content="website">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Acadent">
    <meta
        name="twitter:description"
        content="Sistema de gestão para clínicas odontológicas."
    >
    <meta
        name="twitter:image"
        content="https://www.acadent.com.br/images/favicon.png"
    >

    @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
    @inertiaHead
</head>

<body class="font-sans antialiased">
    @inertia
</body>

</html>
