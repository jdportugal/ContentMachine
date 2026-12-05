@php
    // One AI video type's own page (PaginasIa), for its ads: the promise, its example clip and the form. The first one
    // is free for someone not yet registered (Ferramentas::criarGratis): email and photo, and the AI starts at once.
    $d = \App\Services\Ferramentas\Ferramentas::demos()[$demo];
    $t = \App\Services\Ferramentas\PaginasIa::textos()[$demo];
    $tipo = \App\Services\Ferramentas\Ferramentas::lista()[$d['ferramenta']];
    $ex = \App\Services\Ferramentas\Ferramentas::exemplo($demo);
    $comVideo = $tipo['video'] ?? true;
    $campoTexto = $tipo['obras'][substr($demo, strlen('remodelacao-'))]['exemplo'] ?? ($tipo['campo']['exemplo'] ?? null);
    $botao = 'inline-flex items-center justify-center min-h-[52px] px-7 rounded-full bg-coral text-navy text-[15px] font-semibold hover:brightness-105 disabled:opacity-60';
    $sobre = 'text-[11px] tracking-[.3em] text-[#0478A0]';
    $input = 'w-full min-h-[52px] px-4 rounded-[12px] bg-white text-navy text-[16px] border border-[#D9D5CC] focus:outline-none focus:ring-2 focus:ring-cyan';
@endphp
<x-layouts.site :title="$t['titulo'].' · Imocena'">
<x-imoplanta.pagina>
    <x-slot:direita>
        <a href="{{ route('login') }}" class="hover:text-cyan">Entrar</a>
    </x-slot:direita>

    <section class="grid gap-8 lg:gap-14 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] items-start">
        {{-- the promise and its example clip --}}
        <div class="flex flex-col gap-5">
            <div class="flex items-center gap-3"><span class="w-8 h-0.5 bg-coral"></span><span class="{{ $sobre }}">{{ mb_strtoupper($d['nome']) }} · IA</span></div>
            <h1 class="font-display text-[40px] lg:text-[58px] font-medium leading-[1.03] text-navy">{{ $t['titulo'] }}</h1>
            <p class="max-w-xl text-[16px] lg:text-[18px] leading-relaxed text-[#4A5263]">{{ $t['subtitulo'] }}</p>
            @if ($ex['video'])
                <video src="{{ $ex['video'] }}" poster="{{ $ex['poster'] }}" autoplay muted loop playsinline aria-label="Exemplo: {{ $d['nome'] }}"
                       class="w-full aspect-video object-cover rounded-[20px] bg-navy shadow-[0_18px_40px_rgba(14,22,38,0.18)]"></video>
            @endif
            <ul class="flex flex-col gap-2 text-[15px] text-navy">
                @foreach ($t['pontos'] as $ponto)
                    <li class="flex gap-3"><span class="text-coral font-bold">✓</span><span>{{ $ponto }}</span></li>
                @endforeach
            </ul>
        </div>

        {{-- the form: the first one free --}}
        <div id="experimentar" class="lg:sticky lg:top-6 rounded-[24px] bg-white border border-[#E4E1DA] shadow-[0_18px_40px_rgba(14,22,38,0.10)] p-6 lg:p-8 flex flex-col gap-5 scroll-mt-6">
            @auth
                <span class="{{ $sobre }}">EXPERIMENTAR</span>
                <h2 class="font-display text-[30px] leading-tight text-navy">Faça o seu com uma fotografia</h2>
                <p class="text-sm text-[#4A5263]">Usa os créditos da sua conta: {{ \App\Services\Pagamentos\Creditos::rotulo(\App\Services\Ferramentas\Ferramentas::creditosDemo($demo)) }}.</p>
                <a href="{{ \App\Services\Ferramentas\Ferramentas::linkDemo($demo) }}" class="{{ $botao }}">Começar →</a>
            @else
                <span class="{{ $sobre }}">O PRIMEIRO É GRÁTIS</span>
                <h2 class="font-display text-[30px] leading-tight text-navy">Experimente com uma fotografia sua</h2>
                @if (session('ia_enviado'))
                    <p class="rounded-[12px] bg-[#E8F7FA] text-navy text-sm p-4">{{ session('ia_enviado') }}</p>
                @endif
                <form method="POST" action="{{ route('ferramentas.gratis', $demo) }}" enctype="multipart/form-data" class="flex flex-col gap-4"
                      x-data="{ a: false, nome: '' }" x-on:submit="a = true">
                    @csrf
                    <label class="flex flex-col gap-1.5">
                        <span class="text-sm font-semibold text-navy">{{ $t['foto'] }}</span>
                        <span class="relative flex items-center gap-3 min-h-[64px] px-4 rounded-[12px] border border-dashed border-[#C9C4B8] bg-[#FAF8F4] cursor-pointer hover:border-cyan">
                            <span class="text-2xl" aria-hidden="true">📷</span>
                            <span class="text-sm text-[#4A5263]" x-text="nome || 'Escolher fotografia (JPG, PNG)'">Escolher fotografia (JPG, PNG)</span>
                            <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" required class="absolute inset-0 opacity-0 cursor-pointer"
                                   x-on:change="nome = $event.target.files[0]?.name || ''">
                        </span>
                        @error('foto') <span class="text-sm text-coral">{{ $message }}</span> @enderror
                    </label>
                    @if ($campoTexto)
                        <label class="flex flex-col gap-1.5">
                            <span class="text-sm font-semibold text-navy">{{ $tipo['campo']['titulo'] ?? 'Descreva o resultado' }} <span class="font-normal text-[#6B7385]">(opcional)</span></span>
                            <input type="text" name="texto" value="{{ old('texto') }}" maxlength="300" placeholder="{{ $campoTexto }}" class="{{ $input }}">
                        </label>
                    @endif
                    @if ($tipo['direcao'] ?? false)
                        <fieldset class="flex flex-wrap gap-2">
                            <legend class="mb-1.5 text-sm font-semibold text-navy">Direção</legend>
                            @foreach ($tipo['direcao'] as $chave => $rotulo)
                                <label class="cursor-pointer">
                                    <input type="radio" name="direcao" value="{{ $chave }}" class="peer sr-only" @checked(old('direcao', array_key_first($tipo['direcao'])) === $chave)>
                                    <span class="inline-flex min-h-11 items-center px-4 rounded-full border border-[#D9D5CC] text-sm text-navy peer-checked:border-coral peer-checked:bg-coral/10 peer-checked:font-semibold">{{ $rotulo }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                    <label class="flex flex-col gap-1.5">
                        <span class="text-sm font-semibold text-navy">O seu email</span>
                        <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nome@agencia.pt" class="{{ $input }}">
                        @error('email') <span class="text-sm text-coral">{{ $message }}</span> @enderror
                    </label>
                    <button type="submit" class="{{ $botao }}" x-bind:disabled="a">
                        <span x-show="! a">Criar {{ $comVideo ? 'o meu vídeo' : 'a minha fotografia' }} grátis →</span>
                        <span x-show="a" x-cloak>A enviar a fotografia…</span>
                    </button>
                    <p class="text-xs leading-relaxed text-[#6B7385]">
                        Grátis e sem cartão: {{ $comVideo ? 'o primeiro vídeo' : 'a primeira fotografia' }} sai com a marca d'água da Imocena, que pode tirar depois por {{ \App\Services\Pagamentos\Creditos::rotulo(\App\Services\Ferramentas\Ferramentas::CREDITOS_MARCA) }}.
                        Fica pronto em poucos minutos. Ao continuar cria a sua conta e aceita os <a href="{{ route('termos') }}" class="underline">termos</a>.
                        Os resultados são feitos por inteligência artificial e variam.
                    </p>
                </form>
            @endauth
        </div>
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

    <section class="mt-16 lg:mt-24 rounded-[24px] bg-navy text-ivory px-6 py-10 lg:px-14 lg:py-12 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <h2 class="font-display text-[30px] lg:text-[40px] font-medium leading-tight">{{ $t['titulo'] }}</h2>
        <a href="#experimentar" class="{{ $botao }} shrink-0">{{ auth()->check() ? 'Começar →' : 'Experimentar grátis →' }}</a>
    </section>
</x-imoplanta.pagina>
</x-layouts.site>
