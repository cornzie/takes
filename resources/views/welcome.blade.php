<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => 'Find who thinks like you'])
    </head>
    <body class="flex min-h-screen flex-col items-center justify-center bg-zinc-950 p-6 text-white">
        <main class="flex max-w-xl flex-col items-center gap-8 text-center">
            <div class="rounded-2xl bg-gradient-to-br from-orange-500 to-rose-600 px-8 py-10 shadow-2xl -rotate-2">
                <p class="text-2xl font-semibold leading-snug">“Most microservices should have stayed a monolith.”</p>
            </div>

            <div class="space-y-3">
                <h1 class="text-5xl font-bold tracking-tight">Takes Straight From the Oven 🔥</h1>
                <p class="text-lg text-zinc-300">
                    Swipe on anonymous hot takes. We find your <span class="font-semibold text-emerald-400">twin</span>,
                    who votes most like you, and your <span class="font-semibold text-sky-400">nemesis</span>.
                    Names stay hidden until you both say reveal.
                </p>
            </div>

            @if (session('network_blocked'))
                <div class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                    Looks like you're on a VPN or a server network, so we can't start you as a guest.
                    <a href="{{ route('login') }}" class="font-semibold underline">Log in</a> or
                    <a href="{{ route('register') }}" class="font-semibold underline">sign up</a> to play, or switch off your VPN.
                </div>
            @endif

            <div class="flex gap-3">
                <a href="{{ route('swipe') }}" class="rounded-lg bg-orange-500 px-6 py-3 font-semibold hover:bg-orange-400">Start swiping</a>
                <a href="{{ route('hottest') }}" class="rounded-lg border border-zinc-700 px-6 py-3 font-semibold hover:bg-zinc-900">See the hottest</a>
            </div>

            <p class="text-sm text-zinc-400">No account needed. Jump straight in.</p>

            <p class="text-sm text-zinc-500">Polls tell you what people think. We tell you who thinks like you.</p>
        </main>
    </body>
</html>
