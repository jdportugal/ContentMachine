@php
    // The free AI video's form (IaGratis): email first, the photo on the next step. Built for a phone first: one column,
    // 16 px inputs (no zoom on iOS), 52 px buttons that fill the width, the photo picker opening the camera or gallery.
    $t = \App\Services\Ferramentas\PaginasIa::textos()[$demo];
    $comVideo = $tipo['video'] ?? true;
    $campoTexto = $tipo['obras'][substr($demo, strlen('remodelacao-'))]['exemplo'] ?? ($tipo['campo']['exemplo'] ?? null);
    $botao = 'w-full inline-flex items-center justify-center min-h-[52px] px-6 rounded-full bg-coral text-navy text-[16px] font-semibold hover:brightness-105 disabled:opacity-60';
    $input = 'w-full min-h-[52px] px-4 rounded-[12px] bg-white text-navy text-[16px] border border-[#D9D5CC] focus:outline-none focus:ring-2 focus:ring-cyan';
    $sobre = 'text-[11px] tracking-[.3em] text-[#0478A0]';
    $marca = \App\Services\Pagamentos\Creditos::rotulo(\App\Services\Ferramentas\Ferramentas::CREDITOS_MARCA);
@endphp
<div class="flex flex-col gap-4">
    @if ($passo === 'conta')
        <span class="{{ $sobre }}">JÁ TEM CONTA</span>
        <h2 class="font-display text-[28px] leading-tight text-navy">Veja o seu email</h2>
        <p class="text-[15px] text-[#4A5263]">O email <strong class="text-navy">{{ $email }}</strong> já tem conta Imocena. Enviámos-lhe um link para entrar e fazer o vídeo com os créditos da sua conta.</p>
        <button type="button" wire:click="voltar" class="self-start min-h-11 text-sm font-semibold text-navy underline underline-offset-4">Usar outro email</button>

    @elseif ($passo === 'foto')
        <div class="flex items-center justify-between gap-3">
            <span class="{{ $sobre }}">PASSO 2 DE 2</span>
            <button type="button" wire:click="voltar" class="min-h-11 text-[13px] text-[#4A5263] underline underline-offset-4">← {{ $email }}</button>
        </div>
        <h2 class="font-display text-[28px] leading-tight text-navy">Agora, a fotografia</h2>
        <form wire:submit="criar" class="flex flex-col gap-4" x-data="{ nome: '' }">
            <label class="flex flex-col gap-1.5">
                <span class="text-[14px] font-semibold text-navy">{{ $t['foto'] }}</span>
                <span class="relative flex items-center gap-3 min-h-[120px] p-4 rounded-[14px] border-2 border-dashed border-[#C9C4B8] bg-[#FAF8F4] cursor-pointer active:border-cyan">
                    @if ($foto && method_exists($foto, 'isPreviewable') && $foto->isPreviewable())
                        <img src="{{ $foto->temporaryUrl() }}" alt="A sua fotografia" class="w-24 h-20 object-cover rounded-[10px] shrink-0">
                        <span class="text-[14px] text-navy"><strong>Fotografia escolhida.</strong> <span class="text-[#4A5263]">Toque para trocar.</span></span>
                    @else
                        <span class="w-12 h-12 shrink-0 rounded-full bg-coral/15 flex items-center justify-center text-[22px]" aria-hidden="true">📷</span>
                        <span class="text-[15px] text-[#4A5263]" wire:loading.remove wire:target="foto"><strong class="text-navy">Tirar ou escolher fotografia</strong><br>JPG, PNG ou WebP</span>
                    @endif
                    <span wire:loading wire:target="foto" class="text-[15px] text-navy">A carregar a fotografia…</span>
                    <input type="file" wire:model="foto" accept="image/png,image/jpeg,image/webp" class="absolute inset-0 opacity-0 cursor-pointer" aria-label="{{ $t['foto'] }}">
                </span>
                @error('foto') <span class="text-[14px] text-coral">{{ $message }}</span> @enderror
            </label>
            @if ($campoTexto)
                <label class="flex flex-col gap-1.5">
                    <span class="text-[14px] font-semibold text-navy">{{ $tipo['campo']['titulo'] ?? 'Descreva o resultado' }} <span class="font-normal text-[#6B7385]">(opcional)</span></span>
                    <input type="text" wire:model="texto" maxlength="300" placeholder="{{ $campoTexto }}" class="{{ $input }}">
                </label>
            @endif
            @if ($tipo['direcao'] ?? false)
                <fieldset class="flex flex-col gap-1.5">
                    <legend class="mb-1.5 text-[14px] font-semibold text-navy">Para onde vai a câmara?</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($tipo['direcao'] as $chave => $rotulo)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="direcao" value="{{ $chave }}" class="peer sr-only">
                                <span class="flex min-h-[48px] items-center justify-center px-3 rounded-[12px] border border-[#D9D5CC] text-[15px] text-navy peer-checked:border-coral peer-checked:bg-coral/10 peer-checked:font-semibold">{{ $rotulo }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
            <button type="submit" class="{{ $botao }}" wire:loading.attr="disabled" wire:target="criar,foto">
                <span wire:loading.remove wire:target="criar">Criar {{ $comVideo ? 'o meu vídeo' : 'a minha fotografia' }} grátis →</span>
                <span wire:loading wire:target="criar">A começar…</span>
            </button>
            <p class="text-[12px] leading-relaxed text-[#6B7385]">Fica pronto em poucos minutos{{ $comVideo ? '' : ', às vezes segundos' }}. Sai com a marca d'água da Imocena, que pode tirar por {{ $marca }}. Os resultados são feitos por inteligência artificial e variam. Ao continuar aceita os <a href="{{ route('termos') }}" target="_blank" class="underline">termos</a>.</p>
        </form>

    @else
        <span class="{{ $sobre }}">O PRIMEIRO É GRÁTIS · PASSO 1 DE 2</span>
        <h2 class="font-display text-[28px] leading-tight text-navy">Onde lhe enviamos o {{ $comVideo ? 'vídeo' : 'resultado' }}?</h2>
        <form wire:submit="continuar" class="flex flex-col gap-3" novalidate>
            <input type="text" wire:model="nome" placeholder="O seu nome" autocomplete="name" maxlength="80" class="{{ $input }} @error('nome') !border-coral @enderror">
            @error('nome') <p class="-mt-1 text-[14px] text-coral">{{ $message }}</p> @enderror
            <input type="email" wire:model="email" placeholder="O seu email" autocomplete="email" inputmode="email" class="{{ $input }} @error('email') !border-coral @enderror">
            @error('email') <p class="-mt-1 text-[14px] text-coral">{{ $message }}</p> @enderror
            <label class="flex gap-2.5 items-start text-[12px] leading-snug text-[#6B7385]">
                <input type="checkbox" wire:model="marketing" class="mt-0.5 w-4 h-4 shrink-0 accent-cyan">
                <span>{{ \App\Livewire\Landing::MARKETING }} <span class="text-[#8B95A7]">(Opcional)</span></span>
            </label>
            <div aria-hidden="true" class="absolute -left-[9999px] w-px h-px overflow-hidden"><label>Site <input type="text" wire:model="site" tabindex="-1" autocomplete="off"></label></div>
            <button type="submit" class="{{ $botao }}" wire:loading.attr="disabled" wire:target="continuar">
                <span wire:loading.remove wire:target="continuar">Continuar →</span><span wire:loading wire:target="continuar">Um momento…</span>
            </button>
            <p class="text-[12px] text-[#6B7385]">Grátis · sem cartão. A seguir pedimos a fotografia. Veja a <a href="{{ route('privacidade') }}" target="_blank" class="underline">privacidade</a>.</p>
        </form>
    @endif
</div>
