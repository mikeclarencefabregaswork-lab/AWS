<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Applications | Automated Workflow Systems</title>
    @vite('resources/css/app.css')
    @fonts
</head>
<body class="min-h-dvh bg-aws-paper text-aws-ink antialiased selection:bg-blue-200 selection:text-aws-ink">
    <a href="#applications" class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-10 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-aws-blue">Skip to applications</a>

    <header class="border-b border-aws-line bg-white">
        <div class="mx-auto flex max-w-[80rem] items-center justify-between gap-3 px-4 py-4 sm:gap-6 sm:px-8">
            <a href="{{ route('applications.index') }}" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-aws-blue">
                <x-aws-mark />
                <span class="min-w-0">
                    <span class="block text-xl leading-none font-semibold tracking-tight">AWS</span>
                    <span class="mt-1 hidden text-xs leading-tight text-aws-muted sm:block">Automated Workflow Systems</span>
                    <span class="sr-only sm:hidden">Automated Workflow Systems</span>
                </span>
            </a>
            <div class="flex shrink-0 items-center gap-3 sm:gap-5">
                <div class="hidden items-center gap-2.5 border-e border-aws-line pe-5 sm:flex">
                    <span aria-hidden="true" class="grid size-9 place-items-center rounded-full bg-blue-100 text-sm font-semibold text-aws-blue-dark">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="max-w-44 truncate text-sm font-semibold">{{ auth()->user()->name }}</span>
                </div>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-11 rounded-lg border border-aws-line px-3.5 text-sm font-semibold text-aws-muted hover:border-blue-300 hover:text-aws-blue-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aws-blue">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[80rem] px-4 pt-6 pb-14 sm:px-8 sm:pt-9">
        <section class="aws-art relative flex min-h-[17rem] items-center rounded-2xl p-6 text-white sm:min-h-[20rem] sm:rounded-3xl sm:p-11 lg:px-14" aria-labelledby="launcher-title">
            <div class="max-w-xl">
                <h1 id="launcher-title" class="max-w-[12ch] text-[clamp(2.5rem,1.6rem+3vw,4.15rem)] leading-[0.98] font-semibold tracking-[-0.037em] text-balance">Application launcher</h1>
                <p class="mt-4 max-w-[38ch] text-base leading-relaxed text-pretty text-blue-100 sm:mt-5 sm:text-lg">One AWS sign-in for your connected systems.</p>
            </div>
        </section>

        <section id="applications" aria-labelledby="applications-heading" class="mt-8 scroll-mt-6 sm:mt-11">
            <div class="flex flex-wrap items-end justify-between gap-4 sm:gap-6">
                <div>
                    <h2 id="applications-heading" class="text-2xl leading-tight font-semibold tracking-tight sm:text-3xl">Connected applications</h2>
                    <p class="mt-1 text-sm text-aws-muted">{{ $applications->count() }} {{ Str::plural('application', $applications->count()) }}{{ $search === '' ? '' : ' found' }}</p>
                </div>
                <form action="{{ route('applications.index') }}#applications" method="get" role="search" class="flex w-full max-w-xl items-center gap-1.5 rounded-xl border border-aws-line bg-white p-1.5 focus-within:border-aws-blue md:w-auto">
                    <span aria-hidden="true" class="aws-search-icon ms-3 shrink-0 text-aws-muted"></span>
                    <label for="application-search" class="sr-only">Find an application</label>
                    <input id="application-search" type="search" name="q" value="{{ $search }}" placeholder="Find an application" enterkeyhint="search" class="min-h-11 min-w-0 grow rounded-md px-2 text-[0.9375rem] text-aws-ink placeholder:text-aws-muted focus-visible:outline-2 focus-visible:outline-aws-blue md:w-44">
                    @if ($search !== '')
                        <a href="{{ route('applications.index') }}#applications" class="inline-flex min-h-11 items-center rounded-md px-2 text-sm font-semibold text-aws-blue-dark hover:underline focus-visible:outline-2 focus-visible:outline-aws-blue">Clear</a>
                    @endif
                    <button type="submit" class="min-h-11 rounded-lg bg-aws-blue px-3 text-sm font-semibold text-white hover:bg-aws-blue-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aws-blue sm:px-4">Search</button>
                </form>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 sm:gap-5">
                @forelse ($applications as $application)
                    <a href="{{ $application['launch_url'] }}" aria-labelledby="application-{{ $loop->iteration }}" class="group block rounded-2xl border border-aws-line bg-white shadow-[0_4px_16px_#1429550a] hover:border-blue-300 hover:shadow-[0_9px_24px_#14295517] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-aws-blue motion-safe:transition-[border-color,box-shadow,translate] motion-safe:duration-200 motion-safe:hover:-translate-y-0.5">
                        <article class="flex h-full flex-col p-5 sm:p-6">
                            <div class="flex min-h-14 items-start justify-between gap-4">
                                <img src="{{ asset($application['icon']) }}" alt="" width="56" height="56" class="size-14 shrink-0 rounded-xl border border-aws-line bg-white object-contain">
                                @if ($application['sso_enabled'])
                                    <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-2.5 py-1.5 text-xs leading-tight font-semibold text-aws-blue-dark">
                                        <span aria-hidden="true" class="size-1.5 rounded-full bg-aws-blue"></span>Single sign-on
                                    </span>
                                @endif
                            </div>
                            <h3 id="application-{{ $loop->iteration }}" class="mt-4 text-2xl leading-tight font-semibold tracking-tight">{{ $application['name'] }}</h3>
                            <p class="mt-1.5 mb-5 max-w-lg grow text-[0.9375rem] leading-relaxed text-aws-muted">{{ $application['description'] }}</p>
                            <div class="flex items-center justify-between gap-3 border-t border-aws-line pt-4 text-sm font-semibold text-aws-blue-dark">
                                <span class="group-hover:underline">Open application</span>
                                <span aria-hidden="true" class="aws-launch-icon"></span>
                            </div>
                        </article>
                    </a>
                @empty
                    <div class="rounded-2xl border border-aws-line bg-white p-6 sm:col-span-2">
                        <h3 class="font-semibold">No applications match your search.</h3>
                        <p class="mt-2 text-sm text-aws-muted">Try another app name or <a href="{{ route('applications.index') }}#applications" class="font-semibold text-aws-blue-dark underline underline-offset-2">view all applications</a>.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </main>
</body>
</html>
