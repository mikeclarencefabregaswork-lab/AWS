<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | Automated Workflow Systems</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts
</head>
<body class="min-h-dvh bg-aws-paper text-aws-ink antialiased selection:bg-blue-200 selection:text-aws-ink">
    <main class="grid min-h-dvh grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(29rem,0.95fr)]">
        <aside class="aws-art aws-login-art relative flex min-h-36 flex-col justify-between gap-8 p-6 text-white sm:min-h-48 sm:p-9 lg:gap-20 lg:p-12 xl:p-16" aria-label="Automated Workflow Systems">
            <div class="flex items-center gap-3.5">
                <x-aws-mark class="shadow-sm ring-1 ring-white/25" />
                <span class="text-2xl font-semibold tracking-tight">AWS</span>
            </div>
            <div>
                <p class="max-w-[13ch] text-[clamp(1.75rem,1.2rem+2vw,3.75rem)] leading-none font-semibold tracking-[-0.037em] text-balance">Automated Workflow Systems</p>
                <p class="mt-4 hidden max-w-[33ch] text-base leading-relaxed text-blue-100 lg:block">One sign-in for your connected applications.</p>
            </div>
        </aside>

        <section class="grid grid-cols-1 place-items-center px-4 py-7 sm:px-9 sm:py-12 lg:px-12" aria-labelledby="sign-in-heading">
            <div class="w-full max-w-md rounded-2xl border border-aws-line bg-white p-6 shadow-[0_12px_40px_#14295510] sm:rounded-3xl sm:p-9">
                <h1 id="sign-in-heading" class="text-4xl leading-tight font-semibold tracking-[-0.035em] sm:text-[2.75rem]">Sign in</h1>
                <p class="mt-2 text-[0.9375rem] leading-relaxed text-aws-muted">Enter your AWS account details.</p>

                <form method="post" action="{{ route('login.store') }}" class="mt-7 space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="block text-sm font-semibold">Email address</label>
                        <input id="email" name="email" value="{{ old('email') }}" type="email" autocomplete="username" spellcheck="false" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror class="mt-2 block min-h-[3.25rem] w-full rounded-xl border border-aws-line bg-aws-paper px-3.5 focus-visible:outline-2 focus-visible:outline-aws-blue aria-invalid:border-red-600">
                        @error('email')
                            <p id="email-error" class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-semibold">Password</label>
                        <div class="mt-2 flex items-center gap-2 rounded-xl border border-aws-line bg-aws-paper focus-within:border-aws-blue">
                            <input id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror class="min-h-[3.25rem] min-w-0 grow rounded-xl px-3.5 focus-visible:outline-2 focus-visible:outline-aws-blue aria-invalid:border aria-invalid:border-red-600">
                            <button type="button" data-password-toggle aria-controls="password" hidden class="me-1.5 min-h-11 shrink-0 rounded-lg px-2 text-sm font-semibold text-aws-blue-dark hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-aws-blue">Show password</button>
                        </div>
                        @error('password')
                            <p id="password-error" class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="min-h-[3.25rem] w-full rounded-xl bg-aws-blue px-4 font-semibold text-white shadow-[0_4px_10px_#264bd92b] hover:bg-aws-blue-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aws-blue motion-safe:transition-colors">Sign in</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
