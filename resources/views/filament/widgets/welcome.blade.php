<x-filament-widgets::widget>
    <div class="es-welcome">
        <style>
            .es-welcome { border-radius: 1.1rem; overflow: hidden; background: linear-gradient(135deg, #2a1609 0%, #46230e 60%, #5a2d13 100%); color: #fff; padding: 1.6rem 1.75rem; }
            .es-welcome-date { font-size: .7rem; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; color: #dca47f; margin: 0; }
            .es-welcome h2 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.9rem; font-weight: 500; margin: .35rem 0 0; line-height: 1.15; }
            .es-welcome-lead { margin: .4rem 0 0; color: rgba(255, 255, 255, .7); font-size: .95rem; }
            .es-shortcuts { display: grid; grid-template-columns: repeat(auto-fill, minmax(11.5rem, 1fr)); gap: .65rem; margin-top: 1.4rem; }
            .es-shortcut { display: flex; gap: .7rem; align-items: flex-start; padding: .8rem .9rem; border-radius: .8rem; background: rgba(255, 255, 255, .07); border: 1px solid rgba(255, 255, 255, .09); color: #fff; text-decoration: none; transition: background .15s, transform .15s; }
            .es-shortcut:hover { background: rgba(255, 255, 255, .13); transform: translateY(-1px); }
            .es-shortcut-icon { flex-shrink: 0; width: 2rem; height: 2rem; border-radius: .6rem; display: flex; align-items: center; justify-content: center; background: rgba(207, 132, 85, .2); color: #dca47f; }
            .es-shortcut-icon svg { width: 1.1rem; height: 1.1rem; }
            .es-shortcut strong { display: block; font-weight: 600; font-size: .88rem; }
            .es-shortcut small { display: block; font-size: .75rem; color: rgba(255, 255, 255, .6); margin-top: .1rem; }
        </style>

        <p class="es-welcome-date">{{ now()->format('l j F Y') }}</p>
        <h2>{{ $this->getGreeting() }}</h2>
        <p class="es-welcome-lead">What would you like to work on today?</p>

        <div class="es-shortcuts">
            @foreach ($this->getShortcuts() as $shortcut)
                <a
                    href="{{ $shortcut['url'] }}"
                    class="es-shortcut"
                    @if ($shortcut['external'] ?? false) target="_blank" rel="noopener" @else wire:navigate @endif
                >
                    <span class="es-shortcut-icon">{{ \Filament\Support\generate_icon_html($shortcut['icon']) }}</span>
                    <span>
                        <strong>{{ $shortcut['label'] }}</strong>
                        <small>{{ $shortcut['description'] }}</small>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
