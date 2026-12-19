<x-layouts.guest title="Connexion">
    <div class="w-full max-w-sm">
        {{-- Brand: app name + hostname --}}
        <div class="mb-6 text-center">
            <div class="mx-auto mb-3 grid size-12 place-items-center rounded-2xl bg-emerald-500 text-white shadow-lg shadow-emerald-500/40">
                <x-icon name="server" class="size-6" />
            </div>
            <h1 class="text-xl font-semibold">{{ config('app.name') }}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">{{ config('occ.hostname') }}</p>
        </div>

        {{-- Login card --}}
        <x-card>
            <form method="POST" action="{{ route('login') }}" x-data="loginForm" x-on:submit="submit" class="space-y-4">
                @csrf

                {{-- Error (wrong credentials / throttle) --}}
                @error('email')
                    <p role="alert" class="rounded-xl bg-rose-500/10 px-3 py-2 text-sm text-rose-700 ring-1 ring-rose-500/30 dark:text-rose-300">{{ $message }}</p>
                @enderror

                {{-- Email --}}
                <div class="space-y-1">
                    <label for="email" class="text-sm font-medium">E-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                        class="w-full rounded-xl border-0 bg-white/60 px-3 py-2 ring-1 ring-emerald-500/30 focus:ring-2 focus:ring-emerald-500 focus:outline-none dark:bg-white/5">
                </div>

                {{-- Password + show/hide toggle --}}
                <div class="space-y-1">
                    <label for="password" class="text-sm font-medium">Mot de passe</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" x-bind:type="visible ? 'text' : 'password'" required autocomplete="current-password"
                            class="w-full rounded-xl border-0 bg-white/60 py-2 pr-10 pl-3 ring-1 ring-emerald-500/30 focus:ring-2 focus:ring-emerald-500 focus:outline-none dark:bg-white/5">
                        <button type="button" x-on:click="toggle()" x-cloak class="absolute inset-y-0 right-0 grid w-10 place-items-center text-slate-500 hover:text-emerald-600"
                            x-bind:aria-label="visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'">
                            <x-icon name="eye" class="size-5" x-show="!visible" />
                            <x-icon name="eye-off" class="size-5" x-show="visible" />
                        </button>
                    </div>
                </div>

                {{-- Remember me --}}
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 rounded accent-emerald-500">
                    Se souvenir de moi
                </label>

                {{-- Submit --}}
                <x-button type="submit" class="w-full" x-bind:disabled="busy">
                    <x-icon name="log-in" class="size-5" />
                    <span x-text="busy ? 'Connexion…' : 'Se connecter'">Se connecter</span>
                </x-button>
            </form>
        </x-card>
    </div>
</x-layouts.guest>
