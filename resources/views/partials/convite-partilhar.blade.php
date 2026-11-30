{{-- "Convide um colega" for buyers (thank-you page, account): the link to share; each colleague's free video
     made by it adds 1 video credit to this account (Convites::creditar). $c from Landing::convite(). --}}
<section class="{{ ! empty($claro) ? 'mt-6 rounded-[18px] bg-white border border-[#E4E1DA]' : 'mt-10 rounded-[20px] bg-navy-2 border border-ivory/12' }} p-5 sm:p-6 flex flex-col gap-3">
    <span class="text-xs tracking-[.28em] text-coral">CONVIDE UM COLEGA · +1 VÍDEO GRÁTIS</span>
    <p class="text-[15px] leading-relaxed text-[#C9CED6]">Envie o seu link a um colega consultor. Ele faz o vídeo grátis dele e nós juntamos <strong class="text-ivory font-medium">1 vídeo sem marca d’água</strong> à sua conta, para outro imóvel seu. Um por cada colega, até {{ \App\Services\Leads\Convites::MAX_CREDITOS }}.</p>
    <div class="flex flex-wrap gap-2.5" x-data="{ copiado: false }">
        <a href="{{ $c['whatsapp'] }}" target="_blank" rel="noopener"
           class="inline-flex items-center justify-center gap-2 min-h-[48px] px-5 rounded-full bg-[#25D366] text-navy font-semibold hover:brightness-105">Enviar por WhatsApp</a>
        <button type="button" class="inline-flex items-center justify-center min-h-[48px] px-5 rounded-full border border-ivory/40 text-ivory font-semibold hover:bg-ivory/5"
                x-on:click="navigator.clipboard && navigator.clipboard.writeText(@js($c['link'])).then(() => { copiado = true; setTimeout(() => copiado = false, 2500) })"
                x-text="copiado ? 'Link copiado ✓' : 'Copiar o link'">Copiar o link</button>
    </div>
    <p class="truncate text-xs text-[#8B95A7] select-all">{{ $c['link'] }}</p>
    <p class="text-xs text-[#8B95A7]">Avisamos {{ $c['email'] }} sempre que um colega fizer o vídeo dele.</p>
</section>
