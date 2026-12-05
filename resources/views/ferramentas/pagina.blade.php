@php
    // One AI video type's own page (PaginasIa), for its ads: the promise, its example clip and the form. The first one
    // is free for someone not yet registered (Ferramentas::criarGratis): email and photo, and the AI starts at once.
    $d = \App\Services\Ferramentas\Ferramentas::demos()[$demo];
    $t = \App\Services\Ferramentas\PaginasIa::textos()[$demo];
    $tipo = \App\Services\Ferramentas\Ferramentas::lista()[$d['ferramenta']];
    $ex = \App\Services\Ferramentas\Ferramentas::exemplo($demo);
    $comVideo = $tipo['video'] ?? true;
    $botao = 'inline-flex items-center justify-center min-h-[52px] px-7 rounded-full bg-coral text-navy text-[15px] font-semibold hover:brightness-105 disabled:opacity-60';
    $sobre = 'text-[11px] tracking-[.3em] text-[#0478A0]';
@endphp
<x-layouts.site :title="$t['titulo'].' · Imocena'">
<x-imoplanta.pagina>
    <x-slot:direita>
        <a href="{{ route('login') }}" class="hover:text-cyan">Entrar</a>
    </x-slot:direita>

    {{-- On a phone, in this order: the promise, the example clip, the form, the points. On a computer the form is a
         column of its own on the right, beside them. --}}
    <section class="grid gap-6 lg:gap-x-14 lg:gap-y-6 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] items-start">
        <div class="flex flex-col gap-4 lg:col-start-1">
            <div class="flex items-center gap-3"><span class="w-8 h-0.5 bg-coral"></span><span class="{{ $sobre }}">{{ mb_strtoupper($d['nome']) }} · IA</span></div>
            <h1 class="font-display text-[36px] sm:text-[44px] lg:text-[58px] font-medium leading-[1.03] text-navy">{{ $t['titulo'] }}</h1>
            <p class="max-w-xl text-[16px] lg:text-[18px] leading-relaxed text-[#4A5263]">{{ $t['subtitulo'] }}</p>
        </div>
        @if ($ex['video'])
            <video src="{{ $ex['video'] }}" poster="{{ $ex['poster'] }}" autoplay muted loop playsinline aria-label="Exemplo: {{ $d['nome'] }}"
                   class="lg:col-start-1 w-full aspect-video object-cover rounded-[18px] bg-navy shadow-[0_18px_40px_rgba(14,22,38,0.18)]"></video>
        @endif
        <div id="experimentar" x-data x-intersect:enter="$dispatch('form-visivel', true)" x-intersect:leave="$dispatch('form-visivel', false)"
             class="lg:col-start-2 lg:row-start-1 lg:row-span-3 lg:sticky lg:top-6 rounded-[22px] bg-white border border-[#E4E1DA] shadow-[0_18px_40px_rgba(14,22,38,0.10)] p-5 sm:p-7 lg:p-8 scroll-mt-4">
            @auth
                <div class="flex flex-col gap-4">
                    <span class="{{ $sobre }}">EXPERIMENTAR</span>
                    <h2 class="font-display text-[28px] leading-tight text-navy">Faça o seu com uma fotografia</h2>
                    <p class="text-[15px] text-[#4A5263]">Usa os créditos da sua conta: {{ \App\Services\Pagamentos\Creditos::rotulo(\App\Services\Ferramentas\Ferramentas::creditosDemo($demo)) }}.</p>
                    <a href="{{ \App\Services\Ferramentas\Ferramentas::linkDemo($demo) }}" class="{{ $botao }} w-full">Começar →</a>
                </div>
            @else
                <livewire:ia-gratis :demo="$demo" />
            @endauth
        </div>
        <ul class="lg:col-start-1 flex flex-col gap-2.5 text-[15px] text-navy">
            @foreach ($t['pontos'] as $ponto)
                <li class="flex gap-3"><span class="text-coral font-bold">✓</span><span>{{ $ponto }}</span></li>
            @endforeach
        </ul>
    </section>

    {{-- how it works --}}
    <section class="mt-16 lg:mt-24">
        <div class="flex items-center gap-3"><span class="w-8 h-0.5 bg-coral"></span><span class="{{ $sobre }}">COMO FUNCIONA</span></div>
        <ol class="mt-6 grid gap-5 sm:grid-cols-3">
            @foreach ([['1', 'Envie a fotografia', $tipo['envio'].'. Só precisa do seu email.'],
                       ['2', 'A IA trabalha', $comVideo ? 'Cria as imagens e anima-as num vídeo de '.$tipo['segundos'].' segundos, em alta definição.' : 'Limpa a fotografia, sem mudar o espaço.'],
                       ['3', 'Descarregue', 'Pronto para o anúncio, o Instagram, o Facebook e o WhatsApp.']] as [$n, $titulo, $texto])
                <li class="rounded-[20px] bg-white/70 border border-[#E4E1DA] p-6 flex flex-col gap-2">
                    <span class="font-display text-[36px] leading-none text-coral">{{ $n }}</span>
                    <h3 class="font-display text-[22px] text-navy">{{ $titulo }}</h3>
                    <p class="text-[15px] text-[#4A5263]">{{ $texto }}</p>
                </li>
            @endforeach
        </ol>
        <p class="mt-6 text-sm text-[#4A5263]">Quer ver as outras? <a href="{{ route('ferramentas.sobre') }}" class="underline">Todas as ferramentas IA</a> · <a href="{{ route('guias.ver', $d['guia']) }}" class="underline">Guia: {{ mb_strtolower($d['nome']) }}</a></p>
    </section>

    <section class="mt-16 mb-24 lg:mb-0 lg:mt-24 rounded-[24px] bg-navy text-ivory px-6 py-10 lg:px-14 lg:py-12 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <h2 class="font-display text-[30px] lg:text-[40px] font-medium leading-tight">{{ $t['titulo'] }}</h2>
        <a href="#experimentar" class="{{ $botao }} shrink-0">{{ auth()->check() ? 'Começar →' : 'Experimentar grátis →' }}</a>
    </section>
    {{-- On a phone: a button at the bottom while the form is off screen. --}}
    <div x-data="{ ver: false }" x-on:form-visivel.window="ver = ! $event.detail" x-init="ver = true" x-show="ver" x-transition.opacity
         class="lg:hidden fixed inset-x-0 bottom-0 z-40 p-3 bg-gradient-to-t from-[#F4F1EA] via-[#F4F1EA]/95 to-transparent" style="padding-bottom: max(12px, env(safe-area-inset-bottom))">
        <a href="#experimentar" class="{{ $botao }} w-full">{{ auth()->check() ? 'Começar →' : 'Experimentar grátis →' }}</a>
    </div>
</x-imoplanta.pagina>
</x-layouts.site>
