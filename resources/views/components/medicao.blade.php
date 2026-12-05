{{-- Measurement (Meta Pixel, GA4, Clarity), after cookie consent: the public site and the customers' app pages. --}}
@php
    $pixel = (string) config('contentmachine.meta_pixel');
    $ga4 = (string) config('contentmachine.ga4');
    $clarity = (string) config('contentmachine.clarity');
    $medicao = $pixel !== '' || $ga4 !== '' || $clarity !== '';
@endphp
@if ($medicao)
{{-- Measurement (Meta Pixel, Google Analytics, Microsoft Clarity) loads only after "Aceitar" on the cookie banner.
     Lead: a listing link accepted (Landing::pedir). Purchase: the thank-you page, once. --}}
<script>
window.imocenaMedicao = (function () {
    const PIXEL = @js($pixel), GA4 = @js($ga4), CLARITY = @js($clarity);
    let ativo = false;
    const fila = [];
    function carregar() {
        if (ativo) return; ativo = true;
        if (PIXEL) {
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', PIXEL); fbq('track', 'PageView');
        }
        if (GA4) {
            const t = document.createElement('script'); t.async = true; t.src = 'https://www.googletagmanager.com/gtag/js?id=' + GA4; document.head.appendChild(t);
            window.dataLayer = window.dataLayer || []; window.gtag = function(){ dataLayer.push(arguments); };
            gtag('js', new Date());
            gtag('consent', 'default', { ad_storage: 'granted', analytics_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted' });
            gtag('config', GA4);
        }
        if (CLARITY) {
            (function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,'clarity','script',CLARITY);
            clarity('consentv2', { ad_Storage: 'denied', analytics_Storage: 'granted' });
        }
        fila.splice(0).forEach(fn => fn());
    }
    // Each event runs now if measurement is on, or when the visitor accepts.
    function quando(fn) { ativo ? fn() : fila.push(fn); }
    return {
        carregar, quando,
        agencia(a) { quando(() => { window.fbq && fbq('trackCustom', 'EscolheuAgencia', { agencia: a }); window.gtag && gtag('event', 'select_content', { content_type: 'agencia', item_id: a }); if (window.clarity) { clarity('set', 'agencia', a); clarity('event', 'escolheu-agencia'); } }); },
        lead(id) { quando(() => { window.fbq && fbq('track', 'Lead', {}, { eventID: 'lead-' + id }); window.gtag && gtag('event', 'generate_lead', { lead_id: 'lead-' + id }); if (window.clarity) { clarity('event', 'pediu-video'); clarity('upgrade', 'pediu-video'); } }); },
        // The free AI video (IaGratis): eventID ia-<id>, the same the server sends (MetaConversoes), so Meta counts it once.
        leadIa(id, demo) { quando(() => { window.fbq && fbq('track', 'Lead', { content_name: demo }, { eventID: 'ia-' + id }); window.gtag && gtag('event', 'generate_lead', { lead_id: 'ia-' + id, item_name: demo }); if (window.clarity) { clarity('event', 'pediu-video-ia'); clarity('upgrade', 'pediu-video-ia'); } }); },
        compra(c) { quando(() => {
            window.fbq && fbq('track', 'Purchase', { value: c.valor, currency: c.moeda, num_items: c.videos, content_type: 'product' }, { eventID: c.id });
            if (window.clarity) { clarity('event', 'comprou'); clarity('upgrade', 'comprou'); }
            window.gtag && gtag('event', 'purchase', { transaction_id: c.id, value: c.valor, currency: c.moeda, items: [{ item_id: 'videos-' + c.videos, item_name: c.videos > 1 ? 'Pack ' + c.videos + ' vídeos' : 'Vídeo', quantity: 1, price: c.valor }] });
        }); },
    };
})();
if (document.cookie.split('; ').includes('imocena_cookies=sim')) imocenaMedicao.carregar();
document.addEventListener('livewire:init', () => { Livewire.on('lead-criado', ({ id }) => imocenaMedicao.lead(id)); Livewire.on('agencia-escolhida', ({ agencia }) => imocenaMedicao.agencia(agencia)); });
</script>
@endif
@if ($medicao && (session('medir_lead_ia') || session('medir_compra')))
{{-- Handed over from a redirect (an AI video started, a pack bought from one): the page that sent here could not fire them. --}}
<script>
    @if ($l = session('medir_lead_ia')) imocenaMedicao.leadIa(@js($l['id']), @js($l['demo'])); @endif
    @if ($c = session('medir_compra')) imocenaMedicao.compra(@js($c)); @endif
</script>
@endif

