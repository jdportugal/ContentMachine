@php
    // Local service page: photography, filmed video and drone on site, in Viseu and its district.
    // The homepage sells the self-serve video ("sem filmar"); this page is the one place that sells a visit.
    // Prices are shown with IVA included, like everywhere else on the site.
    $whatsapp = '351961580861';   // WhatsApp and phone of the business, digits only with the country code
    $wa = fn (string $texto) => 'https://wa.me/'.$whatsapp.'?text='.rawurlencode($texto);
@endphp
<x-layouts.site
    title="Fotografia, vídeo e drone de imóveis em Viseu · Imocena"
    description="Fotografia, vídeo e drone de imóveis em Viseu e no distrito. Preços fixos desde 75 € com IVA incluído, deslocação incluída até 30 km e entrega em 48 horas.">
<style>
@verbatim

  .viseu {
    --navy: #0e1626;
    --navy-2: #131d30;
    --line-dark: rgba(244, 241, 234, .12);
    --cream: #f4f1ea;
    --paper: #f1efea;
    --ink: #0e1626;
    --muted-dark: #c9ced6;
    --muted-light: #4a5263;
    --coral: #f06052;
    --teal: #3fa9b8;
    --serif: "Cormorant Garamond", Georgia, "Times New Roman", serif;
    --sans: Poppins, system-ui, sans-serif;
  }
  .viseu, .viseu * { box-sizing: border-box; }
  .viseu { margin: 0; font-family: var(--sans); font-weight: 300; font-size: 16.8px; line-height: 1.6; color: var(--cream); background: var(--navy); -webkit-font-smoothing: antialiased; }
  .viseu a { color: inherit; }
  .viseu .wrap { max-width: 1180px; margin: 0 auto; padding: 0 24px; }
  .viseu h1, .viseu h2 { font-family: var(--serif); font-weight: 400; letter-spacing: -.01em; margin: 0; }
  .viseu h1 { font-size: clamp(42px, 6.2vw, 72px); line-height: 1; }
  .viseu h2 { font-size: clamp(34px, 4.6vw, 58px); line-height: 1.02; }
  .viseu h1 em, .viseu h2 em { font-style: italic; }
  .viseu h3 { font-family: var(--sans); font-weight: 600; font-size: 20px; line-height: 1.4; letter-spacing: -.01em; margin: 0; }
  .viseu p { margin: 0; }
  .viseu .eyebrow { display: flex; align-items: center; gap: 14px; font-size: 11.5px; letter-spacing: .28em; text-transform: uppercase; color: var(--teal); margin-bottom: 18px; font-weight: 400; }
  .viseu .eyebrow::before { content: ""; width: 40px; height: 1px; background: var(--teal); flex: none; }

  /* Botões */
  .viseu .btn { display: inline-flex; align-items: center; gap: 8px; padding: 14px 24px; border-radius: 999px; font-family: var(--sans); font-size: 14.5px; font-weight: 600; text-decoration: none; border: 1px solid transparent; transition: transform .15s ease, background .15s ease, border-color .15s ease; white-space: nowrap; }
  .viseu .btn:hover { transform: translateY(-1px); }
  .viseu .btn-primary { background: var(--coral); color: var(--navy); }
  .viseu .btn-primary:hover { background: #f4776b; }
  .viseu .btn-ghost { border-color: rgba(244, 241, 234, .35); color: var(--cream); font-weight: 400; }
  .viseu .btn-ghost:hover { border-color: var(--cream); }
  .viseu .btn-sm { padding: 10px 18px; font-size: 13px; }
  .viseu .btn:focus-visible, .viseu a:focus-visible { outline: 2px solid var(--teal); outline-offset: 3px; }

  /* Faixa de promoção, sempre visível */
  .viseu .promo { position: sticky; top: 0; z-index: 50; background: var(--coral); color: var(--navy); display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 4px 16px; padding: 10px 16px; font-size: 14px; font-weight: 400; text-align: center; line-height: 1.35; box-shadow: 0 2px 14px rgba(0, 0, 0, .25); }
  .viseu .promo strong { font-weight: 600; }
  .viseu .promo a { font-weight: 600; white-space: nowrap; text-underline-offset: 3px; }
  .viseu section[id] { scroll-margin-top: 56px; }
  @media (max-width: 600px) { .viseu .promo { font-size: 13px; padding: 9px 12px; } .viseu .promo .more { display: none; } }

  /* Cabeçalho */
  .viseu header { padding: 20px 0; }
  .viseu header .wrap { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
  .viseu .logo { font-family: var(--serif); font-size: 26px; text-decoration: none; letter-spacing: -.01em; }
  .viseu .logo span { color: var(--coral); }
  .viseu nav { display: flex; align-items: center; gap: 26px; font-size: 13.5px; }
  .viseu nav a { text-decoration: none; color: var(--muted-dark); }
  .viseu nav a:hover { color: var(--cream); }
  .viseu nav a.btn { color: var(--navy); }

  /* Hero */
  .viseu .hero { padding: 72px 0 96px; }
  .viseu .hero h1 em { color: var(--coral); }
  .viseu .hero .lead { max-width: 620px; margin-top: 26px; font-size: 17px; color: var(--muted-dark); }
  .viseu .hero .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 34px; }
  .viseu .ticks { display: flex; flex-wrap: wrap; gap: 10px 28px; margin: 30px 0 0; padding: 0; list-style: none; font-size: 13.5px; color: var(--muted-dark); }
  .viseu .ticks li::before { content: "✓"; color: var(--teal); margin-right: 8px; }

  /* Secções */
  .viseu section { padding: 92px 0; }
  .viseu .light { background: var(--paper); color: var(--ink); }
  .viseu .light .sub { color: var(--muted-light); }
  .viseu .sub { max-width: 640px; margin-top: 18px; color: var(--muted-dark); }
  .viseu .light .eyebrow { color: #2b8896; }
  .viseu .light .eyebrow::before { background: #2b8896; }

  /* Zona */
  .viseu .zona { padding: 0 0 96px; }
  .viseu .zona .two { align-items: center; }
  .viseu .towns { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; gap: 10px; }
  .viseu .towns li { border: 1px solid var(--line-dark); background: var(--navy-2); border-radius: 999px; padding: 8px 16px; font-size: 14px; color: var(--muted-dark); }
  .viseu .towns li.home { background: var(--coral); border-color: var(--coral); color: var(--navy); font-weight: 600; }

  /* Pacotes */
  .viseu .packs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; margin-top: 48px; align-items: stretch; }
  .viseu .pack { background: #fff; border-top: 2px solid var(--coral); padding: 30px 28px 28px; display: flex; flex-direction: column; position: relative; }
  .viseu .pack.featured { background: var(--navy); color: var(--cream); }
  .viseu .tag { position: absolute; top: -13px; left: 28px; background: var(--coral); color: var(--navy); font-size: 11px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; padding: 4px 12px; border-radius: 999px; }
  .viseu .pack .what { font-size: 14px; color: var(--muted-light); margin-top: 6px; min-height: 44px; }
  .viseu .pack.featured .what { color: var(--muted-dark); }
  .viseu .prices { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 22px 0 6px; padding: 18px 0; border-top: 1px solid rgba(14, 22, 38, .1); border-bottom: 1px solid rgba(14, 22, 38, .1); }
  .viseu .pack.featured .prices { border-color: var(--line-dark); }
  .viseu .prices small { display: block; font-size: 11px; letter-spacing: .16em; text-transform: uppercase; color: var(--muted-light); font-weight: 400; }
  .viseu .pack.featured .prices small { color: var(--muted-dark); }
  .viseu .prices b { font-family: var(--serif); font-weight: 400; font-size: 46px; line-height: 1.05; letter-spacing: -.02em; }
  .viseu .prices b span { font-family: var(--sans); font-size: 13px; font-weight: 300; letter-spacing: 0; margin-left: 4px; }
  .viseu .pack ul { list-style: none; padding: 0; margin: 18px 0 26px; font-size: 14.5px; display: grid; gap: 9px; flex: 1; align-content: start; }
  .viseu .pack li { padding-left: 24px; position: relative; }
  .viseu .pack li::before { content: "✓"; position: absolute; left: 0; color: var(--coral); font-weight: 600; }
  .viseu .pack li.plus { font-weight: 600; }
  .viseu .pack li.hl { background: rgba(240, 96, 82, .14); border: 1px solid rgba(240, 96, 82, .45); border-radius: 8px; padding: 10px 12px 10px 34px; margin: 2px 0; }
  .viseu .pack li.hl::before { left: 12px; }
  .viseu .pack li.hl strong { font-weight: 600; color: var(--coral); }
  .viseu .pack .btn { justify-content: center; }
  .viseu .pack:not(.featured) .btn { background: var(--navy); color: var(--cream); }
  .viseu .pack:not(.featured) .btn:hover { background: #1b2740; }

  .viseu .also { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; margin-top: 22px; }
  .viseu .also > div { background: #fff; padding: 24px 28px; display: flex; justify-content: space-between; align-items: center; gap: 20px; }
  .viseu .also p { font-size: 14px; color: var(--muted-light); margin-top: 4px; }
  .viseu .also b { font-family: var(--serif); font-weight: 400; font-size: 34px; white-space: nowrap; line-height: 1; }
  .viseu .also b span { font-family: var(--sans); font-size: 12px; font-weight: 300; margin-left: 3px; }
  .viseu .also b i { font-family: var(--sans); font-style: normal; font-size: 12px; font-weight: 300; margin-right: 5px; }
  .viseu .fine { margin-top: 26px; font-size: 13.5px; color: var(--muted-light); max-width: 820px; }

  /* Passos */
  .viseu .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; margin-top: 48px; }
  .viseu .step { background: var(--navy-2); border: 1px solid var(--line-dark); border-radius: 10px; padding: 28px; }
  .viseu .step .n { font-family: var(--serif); font-size: 44px; line-height: 1; color: var(--coral); }
  .viseu .step h3 { margin: 16px 0 8px; font-size: 18px; }
  .viseu .step p { font-size: 14.5px; color: var(--muted-dark); }

  /* Extras + FAQ */
  .viseu .two { display: grid; grid-template-columns: 1fr 1fr; gap: 64px; }
  .viseu .extras { margin: 34px 0 0; padding: 0; list-style: none; }
  .viseu .extras li { display: flex; justify-content: space-between; gap: 20px; padding: 15px 0; border-bottom: 1px solid rgba(14, 22, 38, .12); font-size: 15px; }
  .viseu .extras li span:last-child { font-weight: 600; white-space: nowrap; }
  .viseu details { border-bottom: 1px solid rgba(14, 22, 38, .12); padding: 16px 0; }
  .viseu details:first-of-type { margin-top: 34px; border-top: 1px solid rgba(14, 22, 38, .12); }
  .viseu summary { cursor: pointer; font-weight: 600; font-size: 15.5px; list-style: none; display: flex; justify-content: space-between; gap: 16px; }
  .viseu summary::-webkit-details-marker { display: none; }
  .viseu summary::after { content: "+"; color: var(--coral); font-size: 20px; line-height: 1; }
  .viseu details[open] summary::after { content: "–"; }
  .viseu details p { margin-top: 10px; font-size: 14.5px; color: var(--muted-light); }

  /* Fecho */
  .viseu .close { text-align: center; padding: 104px 0; }
  .viseu .close h2 em { color: var(--coral); }
  .viseu .close p { margin: 20px auto 32px; max-width: 520px; color: var(--muted-dark); }
  .viseu footer { border-top: 1px solid var(--line-dark); padding: 30px 0 44px; font-size: 13px; color: var(--muted-dark); }
  .viseu footer .wrap { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; }
  .viseu footer a { text-decoration: none; }
  .viseu footer a:hover { color: var(--cream); }
  @media (max-width: 900px) {
    .viseu .packs, .viseu .steps, .viseu .also, .viseu .two { grid-template-columns: 1fr; }
    .viseu .two { gap: 56px; }
    .viseu nav a:not(.btn) { display: none; }
    .viseu section { padding: 68px 0; }
    .viseu .hero { padding: 40px 0 72px; }
    .viseu .pack .what { min-height: 0; } }
  @media (prefers-reduced-motion: reduce) { .viseu .btn { transition: none; } }
@endverbatim
</style>
<div class="viseu">

    <div class="promo" role="note">
      <span><strong>Primeira sessão com 50% de desconto</strong><span class="more"> em qualquer pacote.</span></span>
      <a href="{{ $wa('Olá! Queria marcar a minha primeira sessão com 50% de desconto.') }}" target="_blank" rel="noopener">Marcar agora →</a>
    </div>

    <header>
      <div class="wrap">
        <a class="logo" href="{{ route('home') }}">Imocena<span>.</span></a>
        <nav aria-label="Principal">
          <a href="{{ route('home') }}">Vídeo a partir do anúncio</a>
          <a href="#zona">Zona</a>
          <a href="#pacotes">Preços</a>
          <a href="#como">Como funciona</a>
          <a class="btn btn-primary btn-sm" href="{{ $wa('Olá! Queria marcar uma sessão de fotografia/vídeo de um imóvel.') }}" target="_blank" rel="noopener">Marcar sessão →</a>
        </nav>
      </div>
    </header>

    <main>
      <div class="hero">
        <div class="wrap">
          <div class="eyebrow">Fotografia, vídeo e drone · Viseu</div>
          <h1>Fotografamos e filmamos<br>imóveis em Viseu. <em>Entrega em 48 horas.</em></h1>
          <p class="lead">Estamos em Viseu e vamos ao seu imóvel, na cidade e em todo o distrito. Fotografia, vídeo filmado no local e drone para consultores e agências, com preços fixos e à vista.</p>
          <div class="actions">
            <a class="btn btn-primary" href="{{ $wa('Olá! Queria marcar uma sessão de fotografia/vídeo de um imóvel.') }}" target="_blank" rel="noopener">Marcar pelo WhatsApp →</a>
            <a class="btn btn-ghost" href="#pacotes">Ver preços</a>
          </div>
          <ul class="ticks">
            <li>Sediados em Viseu</li>
            <li>Deslocação incluída até 30 km</li>
            <li>Preços fixos, com IVA incluído</li>
          </ul>
        </div>
      </div>

      <section id="zona" class="zona">
        <div class="wrap two">
          <div>
            <div class="eyebrow">Onde trabalhamos</div>
            <h2>Viseu e <em>todo o distrito.</em></h2>
            <p class="sub">Somos de Viseu, por isso marcamos depressa e chegamos a qualquer concelho do distrito. Até 30 km da cidade não paga deslocação.</p>
          </div>
          <div>
            <ul class="towns">
              <li class="home">Viseu</li>
              <li>Mangualde</li><li>Nelas</li><li>Tondela</li><li>Sátão</li>
              <li>Penalva do Castelo</li><li>São Pedro do Sul</li><li>Vouzela</li>
              <li>Oliveira de Frades</li><li>Castro Daire</li><li>Vila Nova de Paiva</li>
              <li>Carregal do Sal</li><li>Santa Comba Dão</li><li>Mortágua</li>
              <li>Lamego</li><li>Moimenta da Beira</li><li>Outros concelhos, a pedido</li>
            </ul>
          </div>
        </div>
      </section>

      <section class="light" id="pacotes">
        <div class="wrap">
          <div class="eyebrow">Pacotes</div>
          <h2>Três pacotes. <em>O preço é este.</em></h2>
          <p class="sub">Escolha o que precisa para o anúncio. O valor depende apenas de ser apartamento ou moradia, e já inclui IVA.</p>

          <div class="packs">
            <article class="pack">
              <h3>Fotos</h3>
              <p class="what">Fotografia profissional para o anúncio.</p>
              <div class="prices">
                <div><small>Apartamento</small><b>75 €</b></div>
                <div><small>Moradia</small><b>100 €</b></div>
              </div>
              <ul>
                <li>Até 25 fotografias editadas (40 em moradias)</li>
                <li>Interiores e exteriores</li>
                <li>Objetos pessoais removidos nas fotos, a pedido</li>
                <li>Entrega em 48 horas</li>
              </ul>
              <a class="btn" href="{{ $wa('Olá! Queria marcar o pacote Fotos.') }}" target="_blank" rel="noopener">Marcar Fotos</a>
            </article>

            <article class="pack">
              <h3>Fotos + Vídeo</h3>
              <p class="what">O anúncio completo, com vídeo filmado no imóvel.</p>
              <div class="prices">
                <div><small>Apartamento</small><b>135 €</b></div>
                <div><small>Moradia</small><b>170 €</b></div>
              </div>
              <ul>
                <li class="plus">Tudo do pacote Fotos</li>
                <li>Vídeo de 30 a 45 segundos, filmado no local</li>
                <li>Versão vertical para redes e horizontal para portais</li>
                <li>Música, logótipo e os seus contactos</li>
              </ul>
              <a class="btn" href="{{ $wa('Olá! Queria marcar o pacote Fotos + Vídeo.') }}" target="_blank" rel="noopener">Marcar Fotos + Vídeo</a>
            </article>

            <article class="pack featured">
              <span class="tag">Recomendado</span>
              <h3>Completo</h3>
              <p class="what">Fotos, vídeo, drone e Reel para as redes sociais, numa só visita.</p>
              <div class="prices">
                <div><small>Apartamento</small><b>185 €</b></div>
                <div><small>Moradia</small><b>235 €</b></div>
              </div>
              <ul>
                <li class="plus">Tudo do pacote Fotos + Vídeo</li>
                <li class="hl"><strong>Reel para redes sociais</strong>, com planos de drone, pronto a publicar no Instagram, TikTok e Facebook</li>
                <li>Fotografias aéreas com drone</li>
                <li>Planos aéreos incluídos no vídeo do anúncio</li>
                <li>2 imagens de remodelação virtual, feitas com IA</li>
              </ul>
              <a class="btn btn-primary" href="{{ $wa('Olá! Queria marcar o pacote Completo.') }}" target="_blank" rel="noopener">Marcar Completo →</a>
            </article>
          </div>

          <div class="also">
            <div>
              <div><h3>Terreno</h3><p>Fotografias e vídeo curto com drone, com os limites do terreno assinalados.</p></div>
              <b>85 €</b>
            </div>
            <div>
              <div><h3>Quintas e imóveis grandes</h3><p>Mais de 300 m² de construção ou vários edifícios. Valor confirmado antes da visita.</p></div>
              <b><i>desde</i>300 €</b>
            </div>
          </div>

          <p class="fine">O desconto de 50% aplica-se à primeira sessão de cada cliente. Todos os preços incluem IVA à taxa legal. Emitimos fatura com NIF. Apartamento: T0 a T3. Moradia: T4 ou superior e todas as moradias. O drone depende das condições meteorológicas e das zonas de voo autorizadas. Os limites de terreno são aproximados, desenhados a partir da informação do cliente, e servem apenas de ilustração. As imagens feitas com IA são sempre identificadas como ilustrativas.</p>
        </div>
      </section>

      <section id="como">
        <div class="wrap">
          <div class="eyebrow">Como funciona</div>
          <h2>Marca hoje, <em>publica esta semana.</em></h2>
          <div class="steps">
            <div class="step"><div class="n">01</div><h3>Marque pelo WhatsApp</h3><p>Diga-nos a morada, a tipologia e quem dá acesso ao imóvel. Combinamos o dia e a hora.</p></div>
            <div class="step"><div class="n">02</div><h3>Vamos ao imóvel</h3><p>A sessão demora entre uma e duas horas. Não precisa de estar presente, desde que haja acesso.</p></div>
            <div class="step"><div class="n">03</div><h3>Recebe em 48 horas</h3><p>Um link com as fotografias prontas para os portais e o vídeo nos dois formatos. Emitimos fatura com NIF.</p></div>
          </div>
        </div>
      </section>

      <section class="light">
        <div class="wrap two">
          <div>
            <div class="eyebrow">Extras</div>
            <h2>Se precisar <em>de mais.</em></h2>
            <ul class="extras">
              <li><span>Vídeo longo, de 1,5 a 2 minutos</span><span>+ 50 €</span></li>
              <li><span>Locução em português de Portugal</span><span>+ 35 €</span></li>
              <li><span>Imagem de remodelação virtual com IA</span><span>+ 20 € cada</span></li>
              <li><span>Deslocação para lá de 30 km de Viseu</span><span>0,50 €/km</span></li>
              <li><span>Pack de 5 sessões, válido 6 meses</span><span>– 10%</span></li>
            </ul>
            <p class="fine">Valores com IVA incluído.</p>
          </div>
          <div>
            <div class="eyebrow">Perguntas frequentes</div>
            <h2>Antes de <em>marcar.</em></h2>
            <details>
              <summary>Que zona cobrem?</summary>
              <p>Viseu e todo o distrito. A deslocação está incluída até 30 km da cidade de Viseu; para lá disso, cobramos 0,50 € por quilómetro, só na parte que excede.</p>
            </details>
            <details>
              <summary>E se chover ou estiver vento no dia do drone?</summary>
              <p>Fazemos os interiores na data marcada e voltamos para o drone sem custo adicional. Se preferir, reagendamos a sessão inteira.</p>
            </details>
            <details>
              <summary>O vídeo é filmado ou feito a partir das fotografias?</summary>
              <p>É filmado no imóvel. Se só precisa de um vídeo a partir das fotografias do anúncio, pode fazê-lo em <a href="{{ route('home') }}">imocena.com</a>, sem visita.</p>
            </details>
            <details>
              <summary>Posso cancelar ou mudar a data?</summary>
              <p>Sim, sem custos, até 24 horas antes da sessão.</p>
            </details>
            <details>
              <summary>Como é feito o pagamento?</summary>
              <p>Por transferência ou MB Way, depois da entrega. Enviamos fatura com o seu NIF ou o da agência.</p>
            </details>
          </div>
        </div>
      </section>

      <div class="close">
        <div class="wrap">
          <h2>Tem um imóvel para angariar? <em>Nós tratamos das imagens.</em></h2>
          <p>Envie a morada e a tipologia. Respondemos no próprio dia com as datas disponíveis.</p>
          <a class="btn btn-primary" href="{{ $wa('Olá! Tenho um imóvel para fotografar/filmar.') }}" target="_blank" rel="noopener">Marcar pelo WhatsApp →</a>
          <p style="margin:18px auto 0;font-size:14px">ou ligue para <a href="tel:+{{ $whatsapp }}">961 580 861</a></p>
        </div>
      </div>
    </main>

    <footer>
      <div class="wrap">
        <span>© Imocena · Fotografia, vídeo e drone de imóveis em Viseu</span>
        <span><a href="{{ route('termos') }}">Termos</a> · <a href="{{ route('privacidade') }}">Privacidade</a> · <a href="tel:+{{ $whatsapp }}">961 580 861</a> · <a href="mailto:info@imocena.com">info@imocena.com</a> · <a href="{{ route('home') }}">imocena.com</a></span>
      </div>
    </footer>

</div>
</x-layouts.site>
