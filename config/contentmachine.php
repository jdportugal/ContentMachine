<?php

return [

    /*
     * Listing sites only some accounts see (ListingScraper::visivel): portal key => the
     * accounts' emails as sha256 of the lower-cased address (the repo is public).
     */
    'portais_privados' => [
        'greenwindows' => ['0a84e692659d72c50ff48c68751a52606d5ed0872a08daf7014e8dd5cc096dff'],
    ],

    // Meta Pixel ID for the public site (empty = no pixel). Set META_PIXEL_ID.
    'meta_pixel' => env('META_PIXEL_ID', ''),
    // Server-side Meta events (Conversions API): the token from Events Manager. Empty = off.
    'meta_capi' => [
        'token' => env('META_CAPI_TOKEN', ''),
        'test_code' => env('META_CAPI_TEST_CODE', ''),   // Events Manager → Test events
        'version' => env('META_GRAPH_VERSION', 'v23.0'),
    ],
    // Meta ad results (impressions, clicks, spend) for the admin's campaign funnel: the ad
    // account and a token that can read it (ads_read). Without a token of its own, the
    // Conversions API token is tried. Empty account = the funnel shows the site only.
    'meta_ads' => [
        'conta' => env('META_AD_ACCOUNT_ID', '3244004625793829'),
        'token' => env('META_ADS_TOKEN', ''),
    ],
    // New-listing alerts (alertas:imoveis): the pause between two agents' pages.
    // demo: the alert email carries a demo video of the new listing (its photos under one recorded
    // voice, DemoDoImovel); demo_voz is that recording. No file there = the plain email, no demo.
    'alertas' => [
        'pausa_ms' => (int) env('ALERTAS_PAUSA_MS', 1500),
        'demo' => (bool) env('ALERTAS_DEMO', true),
        'demo_voz' => env('ALERTAS_DEMO_VOZ', storage_path('app/demo-voz/simao_demo_1.mp3')),
    ],
    // The protected progress report (/interno/*): read with "Authorization: Bearer <token>".
    // The token is RELATORIO_TOKEN, or else the file storage/app/relatorio_token; neither = off (404).
    // inicio: when the running totals start; orcamento_diario: today's ad budget in €, for the
    // runway; usd_eur: to put the USD cost ledger in euros; taxa_stripe: Stripe fees, a share of revenue.
    'relatorio' => [
        'token' => env('RELATORIO_TOKEN', ''),
        'inicio' => env('RELATORIO_INICIO', '2026-11-18'),
        'orcamento_diario' => (float) env('RELATORIO_ORCAMENTO_DIARIO', 20),
        'usd_eur' => (float) env('RELATORIO_USD_EUR', 0.92),
        'taxa_stripe' => (float) env('RELATORIO_TAXA_STRIPE', 0.04),
    ],
    // Google Analytics 4 measurement id (G-XXXXXXX). Empty = off.
    'ga4' => env('GA_MEASUREMENT_ID', ''),
    // Microsoft Clarity project id (session recordings and heatmaps, after consent). Empty = off.
    'clarity' => env('CLARITY_ID', 'zhbmj2fuej'),

    /*
    |--------------------------------------------------------------------------
    | Vault (the "brain" / memory — Obsidian)
    |--------------------------------------------------------------------------
    | Folder of Markdown files (.md with YAML frontmatter) that serves as the
    | knowledge base. Mounted as a volume in Docker.
    */
    'vault' => [
        'path' => env('VAULT_PATH', base_path('vault')),
        'folders' => [
            'monitorizacao' => 'monitorizacao',
            'rascunhos' => 'rascunhos',
            'noticias' => 'noticias',
            'publicacoes' => 'publicacoes',
            'clips' => 'clips',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Projects (workspaces)
    |--------------------------------------------------------------------------
    | Each project is its own vault directory with its own settings, design
    | system and language. The active project (per session) repoints the vault.
    | No database — the registry is a JSON file. `default_vault` is the legacy
    | single vault, adopted as the first project; it is NEVER mutated (unlike
    | `vault.path`, which the SetActiveProject middleware overwrites per request).
    */
    'projects' => [
        'root' => env('PROJECTS_PATH', base_path('vaults')),      // where NEW project vaults live
        'registry' => storage_path('app/projects.json'),          // the project list (slug/name/path/language)
        'default_vault' => env('VAULT_PATH', base_path('vault')), // stable path of the seeded default project
        'default_name' => 'Imocena',
        'default_language' => 'pt',                                // narration, prompts and UI copy of the one project
    ],

    /*
    |--------------------------------------------------------------------------
    | Settings — shared vs per-project
    |--------------------------------------------------------------------------
    | All operational settings are per-project (in each project's vault) EXCEPT
    | the API keys, which are shared across every project and stored here (outside
    | any vault). Everything else — channels, sources, profiles, model config —
    | stays per-project.
    */
    'settings' => [
        'keys_path' => storage_path('app/settings-keys.json'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    | 'fake' uses simulated data (no API keys). The real drivers are stubs
    | ready to wire up (Apify, TubeLab, Gemini, etc.) via config/services.
    */
    'monitoring' => [
        'driver' => env('MONITORING_DRIVER', 'fake'),
        'plataformas' => ['youtube', 'instagram', 'tiktok', 'linkedin'],
        // Number of recent posts to collect per network.
        'limite' => (int) env('MONITORING_LIMITE', 12),
        // Networks that do NOT expose public metrics — we show only thumbnails +
        // dates for these. Empty by default: the Apify actors DO return likes/
        // views for Instagram (the old yt-dlp path was the one that could not).
        'sem_metricas' => array_filter(explode(',', (string) env('MONITORING_SEM_METRICAS', ''))),
        // Apify actors for the non-YouTube networks (YouTube uses yt-dlp, free).
        // Requires APIFY_TOKEN. Override the actors per env if you use others.
        'apify' => [
            'instagram' => env('APIFY_ACTOR_INSTAGRAM', 'apify~instagram-scraper'),
            // Profile details (followers, total posts) — the post rows don't carry them.
            'instagram_profile' => env('APIFY_ACTOR_INSTAGRAM_PROFILE', 'apify~instagram-profile-scraper'),
            'tiktok' => env('APIFY_ACTOR_TIKTOK', 'clockworks~tiktok-scraper'),
            'linkedin' => env('APIFY_ACTOR_LINKEDIN', ''), // no reliable actor by default
            // Only used as a FALLBACK: YouTube is collected with yt-dlp, and this
            // takes over when YouTube blocks it ("Sign in to confirm you're not a bot").
            'youtube' => env('APIFY_ACTOR_YOUTUBE', 'streamers~youtube-scraper'),
        ],
    ],

    // Presentation metadata per platform (label, accent color, glyph).
    'plataformas_meta' => [
        'youtube' => ['label' => 'YouTube',   'cor' => '#A93A48', 'glifo' => '▶'],
        'instagram' => ['label' => 'Instagram', 'cor' => '#7A4A8C', 'glifo' => '◉'],
        'tiktok' => ['label' => 'TikTok',    'cor' => '#2C6E6E', 'glifo' => '♪'],
        'linkedin' => ['label' => 'LinkedIn',  'cor' => '#2F5A85', 'glifo' => '▮'],
    ],

    'news' => [
        'driver' => env('NEWS_DRIVER', 'fake'),
        'fontes' => ['youtube', 'reddit', 'twitter', 'tiktok'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Media aggregator (yt-dlp, metadata-only) + LLM (text generation)
    |--------------------------------------------------------------------------
    | Collects recent content from the configured channels (YouTube, TikTok,
    | Instagram, LinkedIn) WITHOUT downloading video — only metadata and captions —
    | and drives the chain of LLM providers (App\Services\Aggregation\LlmClient),
    | by default the Claude Code CLI, with no API key.
    |
    | 'ytdlp_cmd' is the base command: 'yt-dlp' (Docker) or 'python3 -m yt_dlp'
    | (local install via pip --user). 'extractor_args' forces, per platform,
    | extractor arguments — the YouTube 'android' client avoids the recurring
    | "The page needs to be reloaded" error.
    */
    'aggregation' => [
        'ytdlp_cmd' => env('YTDLP_CMD', 'yt-dlp'),
        'limite_por_canal' => (int) env('AGGREGATION_LIMIT', 5),
        // How many days back a normal run may reach. Channels post at very
        // different rates, and without this a quiet channel's months-old video
        // arrives as if it were today's news. 0 = no window (keep the latest N
        // per channel, however old).
        'dias_recentes' => (int) env('AGGREGATION_RECENT_DAYS', 7),
        'sub_langs' => ['pt', 'en'],
        'timeout' => (int) env('AGGREGATION_TIMEOUT', 45), // fail-fast per yt-dlp call (hung channels fail fast)
        // Collect YouTube through the Apify actor instead of local yt-dlp. One
        // API call per channel rather than one subprocess per video, so a run
        // over many channels finishes in minutes and no dead handle stalls it.
        // false (or no actor/token) falls back to yt-dlp.
        'youtube_via_apify' => (bool) env('AGGREGATION_YOUTUBE_VIA_APIFY', true),
        'extractor_args' => [
            'youtube.com' => 'youtube:player_client=android',
            'youtu.be' => 'youtube:player_client=android',
        ],
        'openai_model' => env('AGGREGATION_OPENAI_MODEL', 'gpt-4o-mini'),
        'gemini_model' => env('AGGREGATION_GEMINI_MODEL', 'gemini-1.5-flash'),
        'anthropic_model' => env('AGGREGATION_ANTHROPIC_MODEL', 'claude-opus-5'),
        'anthropic_max_tokens' => (int) env('AGGREGATION_ANTHROPIC_MAX_TOKENS', 8000),

        // LLM provider for the copywriting/topics:
        //   'auto'       → uses the Claude CLI if present, otherwise OpenAI/Gemini/Anthropic
        //   'claude-cli' → runs the Claude Code CLI (reuses your session, no API key)
        //   'openai' | 'gemini' | 'anthropic' → via API (requires a key)
        //   'none'       → disabled (heuristic)
        'llm_provider' => env('LLM_PROVIDER', 'auto'),
        'claude_cli_bin' => env('CLAUDE_CLI_BIN', 'claude'),
        'claude_cli_model' => env('CLAUDE_CLI_MODEL', ''),
        'claude_cli_timeout' => (int) env('CLAUDE_CLI_TIMEOUT', 240),
        // Lets Claude use web search/reading to pull context from the sources
        // while writing the script. Makes generation slower. CLAUDE_CLI_WEB=false disables it.
        'claude_cli_web' => (bool) env('CLAUDE_CLI_WEB', true),

        // Generate a content summary per video (via LLM) during aggregation.
        // Makes collection slower (one call per video); disable with RESUMOS_VIDEO=false.
        'gerar_resumos' => (bool) env('RESUMOS_VIDEO', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Posts (workshop for social-media pieces)
    |--------------------------------------------------------------------------
    | Declarative registry of the piece TYPES. Each type is a "template" that the
    | generic workshop (App\Livewire\Publicacoes\Oficina) knows how to compose, plan
    | with AI and render to an image — adding a format is just adding an entry
    | here. Inspired by AdsMaker's PostTemplate.
    |
    |   formato: 'single' (one body) | 'carousel' (several cards)
    |   proporcao: image ratio (1:1, 4:5, 9:16)
    |   cartoes: { min, max } (for carousels)
    |   gabarito: identifier of the SVG design (see SvgSlideRenderer)
    |   plano_prompt: guidance given to the AI when writing the piece
    |
    | render_driver: 'svg' (offline, deterministic) | 'kie' (kie.ai, requires a key)
    */
    'publicacoes' => [
        'render_driver' => env('PUBLICACOES_RENDER', 'svg'),

        // Resolutions (ratio) available in the workshop. Each type's default comes
        // from its 'proporcao' field; the user can switch before generating.
        'proporcoes' => [
            '1:1' => 'Square · 1:1',
            '4:5' => 'Portrait · 4:5',
            '9:16' => 'Vertical / story · 9:16',
            '16:9' => 'Landscape · 16:9',
        ],

        'tipos' => [
            'post' => [
                'label' => 'Single-page posts',
                'glifo' => '❦',
                'descricao' => 'Square pieces — "Did you know…", announcements, notices.',
                'formato' => 'single',
                'proporcao' => '1:1',
                'cartoes' => ['min' => 1, 'max' => 1],
                'gabarito' => 'quadrado',
                'plataforma_padrao' => 'instagram',
                'plano_prompt' => 'A single, self-contained piece. Short title and a caption of 2 to 4 sentences, sober and cultured tone, no emojis.',
            ],
            'citacao' => [
                'label' => 'Quotes',
                'glifo' => '❝',
                'descricao' => 'A highlighted sentence with its attribution.',
                'formato' => 'single',
                'proporcao' => '1:1',
                'cartoes' => ['min' => 1, 'max' => 1],
                'gabarito' => 'citacao',
                'plataforma_padrao' => 'instagram',
                'plano_prompt' => 'A memorable quote. The title is the quoted sentence (short, ≤ 140 characters); the caption gives the author and a line of context.',
            ],
            'dica' => [
                'label' => 'Quick tips',
                'glifo' => '✦',
                'descricao' => 'A practical tip — "Did you know…", a trick, a principle.',
                'formato' => 'single',
                'proporcao' => '4:5',
                'cartoes' => ['min' => 1, 'max' => 1],
                'gabarito' => 'dica',
                'plataforma_padrao' => 'instagram',
                'plano_prompt' => 'An actionable tip. Title with the benefit; caption with the concrete step in 2 to 3 sentences.',
            ],
            'carrossel' => [
                'label' => 'Carousels',
                'glifo' => '☰',
                'descricao' => 'Sequence of several cards — cover, content, sign-off.',
                'formato' => 'carousel',
                'proporcao' => '4:5',
                'cartoes' => ['min' => 2, 'max' => 10],
                'gabarito' => 'capa-conteudo',
                'plataforma_padrao' => 'instagram',
                'plano_prompt' => 'A didactic carousel. The first card is the cover (clear promise); the following ones each develop one idea; the last wraps up with a synthesis or call to action. Each card: short title + 1 to 2 sentences.',
            ],
            'lista' => [
                'label' => 'Numbered lists',
                'glifo' => '≡',
                'descricao' => 'N terms, steps or principles, one per card.',
                'formato' => 'carousel',
                'proporcao' => '4:5',
                'cartoes' => ['min' => 3, 'max' => 8],
                'gabarito' => 'lista',
                'plataforma_padrao' => 'linkedin',
                'plano_prompt' => 'A numbered list. Cover with the theme ("5 terms to get started"); each following card is a numbered item with a title + one sentence of explanation.',
            ],
            'resumo-semana' => [
                'label' => 'Week in review',
                'glifo' => '☙',
                'descricao' => 'The week\'s AI news, in cards — "This week in AI".',
                'formato' => 'carousel',
                'proporcao' => '4:5',
                'cartoes' => ['min' => 3, 'max' => 6],
                'gabarito' => 'capa-conteudo',
                'plataforma_padrao' => 'linkedin',
                'plano_prompt' => 'A weekly news roundup, "This week in AI" tone: cover with the date/week; each card brings a piece of news with a factual title + one sentence of context; the last card wraps up with a look ahead.',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Scoring (head-of-content standard)
    |--------------------------------------------------------------------------
    | Per-platform weights for computing the performance index (0–100).
    */
    'scoring' => [
        'pesos' => [
            'youtube' => ['likes' => 1.0, 'comentarios' => 3.0, 'partilhas' => 2.0, 'guardados' => 1.5],
            'instagram' => ['likes' => 1.0, 'comentarios' => 2.5, 'partilhas' => 3.0, 'guardados' => 4.0],
            'tiktok' => ['likes' => 1.0, 'comentarios' => 2.0, 'partilhas' => 4.0, 'guardados' => 3.0],
            'linkedin' => ['likes' => 1.0, 'comentarios' => 3.5, 'partilhas' => 3.0, 'guardados' => 1.0],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Animated Clips (animation studio)
    |--------------------------------------------------------------------------
    | Clip generation pipeline: transcription (Whisper), animation planning
    | (GPT + style md), render (Remotion) and composition (ffmpeg).
    | The 'fake' driver runs without keys; 'api' wires up the real services.
    */
    // Unit prices (USD) used by the cost ledger. Adjust to your real plans.
    'custos' => [
        'kie_imagem' => env('CUSTO_KIE_IMAGEM', 0.04),          // per generated image
        // Per-model image prices (kie reports the model on each task); others use kie_imagem.
        'kie_modelos' => [
            'google/nano-banana-edit' => (float) env('CUSTO_KIE_NANO_BANANA_EDIT', 0.02),
            'nano-banana-pro' => (float) env('CUSTO_KIE_NANO_BANANA_PRO', 0.09),   // 18 credits at 1K/2K
        ],
        'kie_video' => env('CUSTO_KIE_VIDEO', 0.40),            // per generated video (5s)
        // Kling 3.0 on kie.ai, mode pro (1080p), USD per second (kie.ai/kling-3-0, 2026-11-26): KieClient::precoKling()
        'kling3_pro_s' => ['som' => (float) env('CUSTO_KLING3_SOM_S', 0.151), 'mudo' => (float) env('CUSTO_KLING3_MUDO_S', 0.101)],
        'elevenlabs_1k_chars' => env('CUSTO_TTS_1K', 0.30),     // per 1k synthesized chars
        'apify_busca' => env('CUSTO_APIFY_BUSCA', 0.01),        // per image-search run
        // fal.ai Sync Lipsync 2 Pro, billed per MINUTE of the finished video
        // (fal's own endpoint billing: unit "minutes", price 5). Assumed
        // pro-rated by the second — correct this against a real invoice if fal
        // turns out to round up to whole minutes.
        'fal_lipsync_min' => env('CUSTO_FAL_LIPSYNC_MIN', 5.00),
        // Refuse a lip-sync whose video is longer than this. At $5/minute an
        // accidental five-minute upload is $25, so the ceiling is a money guard,
        // not a model limit — v2/pro documents none.
        'fal_lipsync_max_seconds' => (int) env('FAL_LIPSYNC_MAX_SECONDS', 120),
        // USD per 1M tokens [input, output], per LlmClient provider.
        'llm_mtok' => [
            'anthropic' => [3.0, 15.0],
            'openai' => [0.15, 0.60],
            'tensorx' => [0.50, 2.00],
            'gemini' => [0.10, 0.40],
        ],
    ],

    'clips' => [
        'driver' => env('CLIPS_DRIVER', 'fake'),
        // Animation planner: 'claude' (CLI/subscription) or 'openai' (API).
        'planner' => env('CLIPS_PLANNER', 'claude'),
        // Output ceiling for the clip/SFX LLM calls. Separate from aggregation's
        // 8000: these prompts return a whole TSX component wrapped in JSON, which
        // is several times a news summary and silently truncates at that ceiling.
        // Raised from 16000 when adaptive thinking was turned on: thinking tokens
        // count against this ceiling, so the old value left a whole TSX component
        // barely any room and truncated (which surfaces as the explicit
        // "raise CLIPS_MAX_TOKENS" error). llm_timeout below is already 600s, so
        // the longer response has time to arrive.
        'max_tokens' => (int) env('CLIPS_MAX_TOKENS', 32000),
        // The Anthropic model for the clip/SFX calls, SEPARATE from aggregation's.
        // Writing a Remotion component that lays itself out across three frames is
        // a harder task than summarising a news item, and these calls are few —
        // so they get the current top model while the aggregator keeps its own.
        'anthropic_model' => env('CLIPS_ANTHROPIC_MODEL', 'claude-opus-5'),
        // How long ONE call to the model may take. Writing a whole component is a
        // minutes-long response, and a ceiling below that times out and retries
        // from scratch — three times — turning one slow generation into three.
        'llm_timeout' => (int) env('CLIPS_LLM_TIMEOUT', 600),
        // How long ONE Remotion render may take. Not a free number: it has to stay
        // below the worker's --timeout, which stays below the queue's retry_after
        // (see config/queue.php) — a render still going when retry_after passes is
        // handed to a second worker, and two of them then write the same file.
        // Raising this means raising all three, in that order.
        'render_timeout' => (int) env('CLIPS_RENDER_TIMEOUT', 3000),
        // Frames painted in parallel. 0 = one per core. Each one in flight is
        // another headless Chrome tab, so lower it if the host runs out of memory
        // before it runs out of cores.
        'render_concurrency' => (int) env('CLIPS_RENDER_CONCURRENCY', 0),
        'claude_binary' => env('CLIPS_CLAUDE_BINARY', 'claude'),
        // Number of Claude CLI attempts (transient failures: API overload, etc.).
        'claude_attempts' => (int) env('CLIPS_CLAUDE_ATTEMPTS', 3),
        // Primary LLM for planning/metadata/research: 'claude' (default) or
        // 'tensorx' (tensorx.ai, OpenAI-compatible) to fully replace it. Either way,
        // a configured Tensorix key is used as an automatic fallback if Claude fails.
        'llm_primary' => env('CLIPS_LLM_PRIMARY', 'claude'),
        // Deep (web) research of the topic before planning.
        'research' => (bool) env('CLIPS_RESEARCH', true),
        'width' => (int) env('CLIPS_WIDTH', 1080),
        'height' => (int) env('CLIPS_HEIGHT', 1920),
        'fps' => (int) env('CLIPS_FPS', 30),
        'voice_id' => env('ELEVENLABS_VOICE_ID', 'EXAVITQu4vr4xnSDxMaL'),
        'openai_model' => env('CLIPS_OPENAI_MODEL', 'gpt-4o'),
        // gpt-4o's completion ceiling; CLIPS_MAX_TOKENS above it is a 400.
        'openai_max_tokens' => (int) env('CLIPS_OPENAI_MAX_TOKENS', 16384),
        // Language hint for Whisper ('' = automatic detection, so the language
        // follows the speech; set e.g. 'pt' only if you want to force it).
        'transcribe_language' => env('CLIPS_TRANSCRIBE_LANGUAGE', ''),
        'remotion_path' => base_path('remotion'),
        // Scroll-captures of websites, cached by url+size+length. Outside the
        // vault: they are re-fetchable, and they are large.
        'site_captures' => storage_path('app/clips/site-captures'),
        'style_md' => base_path('vault/estilo-animacao.md'),
        'disk' => env('CLIPS_DISK', 'local'),
        // Auto-generate on-brand images (Nano Banana / kie.ai) for scenes the
        // planner marks with `generate`. Needs the kie key; off = skipped cleanly.
        'generate_images' => (bool) env('CLIPS_GENERATE_IMAGES', true),
        'image_max' => (int) env('CLIPS_IMAGE_MAX', 8),        // per clip, to bound cost/time
        // How much clip one generated image has to earn. The planner is told to be
        // visually dense and the bare-scene filler tops up whatever is left, so
        // without a per-length budget a 25-second clip asked for as many pictures
        // as a three-minute one — seven paid generations to approve on a short.
        // Lower = more images. image_max above is still the hard ceiling.
        'image_every_seconds' => (int) env('CLIPS_IMAGE_EVERY_SECONDS', 12),
        'image_aspect' => env('CLIPS_IMAGE_ASPECT', '9:16'),   // portrait clips
        // Search the web for the REAL image a suggestion asks for (a person, a
        // logo, a product, a page) before falling back to a generated one. Off =
        // suggestions arrive empty and are generated/uploaded as before.
        'fetch_images' => (bool) env('CLIPS_FETCH_IMAGES', true),
        // A picture whose long edge is under this looks awful fullscreen in a
        // portrait frame, so it is rejected rather than fetched.
        'fetch_min_width' => (int) env('CLIPS_FETCH_MIN_WIDTH', 600),
        'fetch_max_bytes' => (int) env('CLIPS_FETCH_MAX_BYTES', 10485760),
        // Fallback image search when the model's own web search names nothing.
        // Any Apify image-search actor; empty disables the fallback.
        'image_search_actor' => env('APIFY_ACTOR_IMAGE_SEARCH', 'hooli~google-images-scraper'),
        'image_style' => env('CLIPS_IMAGE_STYLE', 'cinematic, photographic, high detail, dramatic lighting, vertical composition, no text or watermarks'),
        // Transcription engine: 'auto' (OpenAI when a key is set, else local
        // Whisper), 'openai' or 'local'. The per-step binding in Settings wins.
        'transcriber' => env('CLIPS_TRANSCRIBER', 'auto'),
        // Time budget for local Whisper (the model size is services.shorts.whisper_model,
        // shared with the Shorts pipeline and editable in Settings → AI & Engine).
        'whisper_timeout' => (int) env('WHISPER_TIMEOUT', 1800),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pipeline steps → API key
    |--------------------------------------------------------------------------
    | Every step that calls a paid provider is listed here so Settings can offer
    | a per-step key picker: with two OpenAI keys you can bill the animation plan
    | to one and the transcription to the other. `kind` decides which providers
    | are offered; an unbound step keeps the old behaviour (provider chain +
    | that provider's default key).
    |
    | `passos_resolvidos` is filled in at runtime by SettingsOverlay — never here.
    */
    'passos' => [
        'noticias_escrita' => ['label' => 'News · writing', 'kind' => 'llm'],
        'noticias_dicas' => ['label' => 'News · tool-tip scripts', 'kind' => 'llm'],
        'noticias_topico' => ['label' => 'News · topic scripts', 'kind' => 'llm'],
        'publicacoes_plano' => ['label' => 'Posts · planning', 'kind' => 'llm'],
        'shorts_selecao' => ['label' => 'Shorts · clip selection', 'kind' => 'llm'],
        'clips_pesquisa' => ['label' => 'Clips · research', 'kind' => 'llm'],
        'clips_plano' => ['label' => 'Clips · animation plan', 'kind' => 'llm'],
        'clips_metadados' => ['label' => 'Clips · title & metadata', 'kind' => 'llm'],
        'vfx_site' => ['label' => 'VFX · which site to film', 'kind' => 'llm'],
        'clips_transcricao' => ['label' => 'Clips · transcription', 'kind' => 'stt'],
        'clips_voz' => ['label' => 'Clips · voiceover', 'kind' => 'tts'],
        'clips_sfx' => ['label' => 'Clips · sound effects', 'kind' => 'tts'],
        'clips_imagens' => ['label' => 'Clips · scene images', 'kind' => 'image'],
        'publicacoes_cartoes' => ['label' => 'Posts · card rendering', 'kind' => 'image'],
        'imoplanta_modelo' => ['label' => 'Imoplanta · plans → 3D model', 'kind' => 'llm'],
        'imoplanta_imagens' => ['label' => 'Imoplanta · photoreal images', 'kind' => 'image'],
    ],

    // Providers each kind of step may be pinned to. 'local' is not an API key —
    // it is local Whisper (scripts/transcribe.py), usable with no key at all.
    'passos_fornecedores' => [
        'llm' => ['anthropic', 'openai', 'gemini', 'tensorx'],
        'stt' => ['openai', 'local'],
        'tts' => ['elevenlabs'],
        'image' => ['kie'],
    ],

    // step => ['provider' => …, 'key' => …]. Written by SettingsOverlay at boot.
    'passos_resolvidos' => [],

    /*
    |--------------------------------------------------------------------------
    | Design System (brand guide for the GENERATED CONTENT)
    |--------------------------------------------------------------------------
    | Markdown file, editable in the app and readable in Obsidian, that describes
    | the visual/verbal identity to apply to the GENERATED content (animated clips
    | and posts). It is injected into those generators' LLM prompts. Distinct from
    | the design of the app's own interface (Brand-Machine-design-system.md).
    */
    'design_system' => [
        'path' => env('DESIGN_SYSTEM_PATH', base_path('vault/design-system.md')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Self-update (Docker deploy)
    |--------------------------------------------------------------------------
    | Powers the "Check for updates" button. `version` is baked into the image at
    | build time (the git sha). The check compares the running image's tag digest
    | against `:latest` on GHCR (anonymous, public). The update itself is performed
    | by a Watchtower sidecar reached over the compose network — the installer sets
    | WATCHTOWER_URL + WATCHTOWER_TOKEN. Empty watchtower_url → the update button is
    | hidden (e.g. local/dev), but the version check still works.
    */
    /*
    |--------------------------------------------------------------------------
    | Queue workers (Settings → Workers)
    |--------------------------------------------------------------------------
    | The queues the app dispatches to, and how to run a worker for each. This is
    | the ONLY source of manageable queue names — the Settings panel starts and
    | stops workers by running a process, so a name that did not come from this
    | whitelist must never reach that command line.
    |
    | `php_binary` matters: under PHP-FPM, PHP_BINARY is the *php-fpm* binary,
    | which cannot run artisan. Set WORKER_PHP_BINARY to the CLI php when the
    | Start button reports that it could not launch.
    |
    | Managing workers only works where the web process and the workers share a
    | host and a process namespace. In the Docker deploy they are separate
    | containers, so the panel shows status as unavailable rather than lying.
    */
    'workers' => [
        'php_binary' => env('WORKER_PHP_BINARY', ''),
        'timeout' => (int) env('WORKER_TIMEOUT', 1800),
        'tries' => (int) env('WORKER_TRIES', 3),
        'queues' => [
            'default' => 'Clips and plans — the main pipeline (3 workers)',
            'render' => 'Final renders, one at a time (all cores)',
            'default-bulk' => 'Outreach/batch clips, after customers',
            'render-bulk' => 'Outreach/batch renders, after customers',
            'previews' => 'SFX and background preview renders',
            'media' => 'Publicações card images (kie.ai)',
        ],
    ],

    /*
    | Imocena runs ONE project: every request and job uses it (SetActiveProject),
    | whatever else the registry holds. Its style, music and end card shape every
    | reel. Leave it without an agent in Resources: a project agent replaces the
    | listing's, and each reel must carry the listing's own agent. Empty = the
    | first project in the registry.
    */
    'project' => env('IMOCENA_PROJECT', ''),

    /*
    | Themes: vault/themes/<slug>/ — each a design system with its own style guide,
    | SFX and backgrounds. Each video is made in one (chosen per video); the
    | default is used for free videos and wherever none was chosen.
    */
    'themes' => [
        'default' => env('IMOCENA_THEME', 'iad-premium'),
    ],

    /*
    | Free-video leads from the public landing page.
    */
    'leads' => [
        'per_hour' => (int) env('LEADS_PER_HOUR', 10),   // form submissions per IP
        'watermark' => env('LEADS_WATERMARK', 'IMOCENA · VÍDEO GRÁTIS'),   // across the free videos
    ],

    /*
    | Stripe. Selling runs on Payment Links made in the dashboard (no API key
    | needed): the landing's buttons open them with the lead as client_reference_id,
    | and the checkout.session.completed webhook (POST /stripe/webhook, verified with
    | the endpoint's signing secret) records the purchase and fulfils it. Without the
    | links the buttons fall back to a mailto:.
    */
    /*
    | The legal entity behind Imocena, shown on the terms, the privacy page and
    | the footer (Portuguese law: name, NIF, address, complaints book, RAL).
    */
    'empresa' => [
        'nome' => env('EMPRESA_NOME', 'Eclipsingredients Unipessoal Lda'),
        'nif' => env('EMPRESA_NIF', '517419122'),
        'morada' => env('EMPRESA_MORADA', 'Travessa da Rua Camilo Castelo Branco, lote 92 B, 3500-393 Viseu'),
        'ral_nome' => env('EMPRESA_RAL_NOME', 'CNIACC – Centro Nacional de Informação e Arbitragem de Conflitos de Consumo'),
        'ral_url' => env('EMPRESA_RAL_URL', 'https://www.cniacc.pt'),
    ],

    'stripe' => [
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', ''),
        'links' => [
            'avulso' => env('STRIPE_LINK_AVULSO', ''),
            // Launch offer: the clean version of the agent's first (free) video for 10 € (metadata videos=1, plano=primeiro).
            'primeiro' => env('STRIPE_LINK_PRIMEIRO', 'https://buy.stripe.com/fZueVc1Qh7BEdZZ7TJcfK0b'),
            // The clean version of a free video: the single video's price (20 €, metadata videos=1). Paid with
            // the free video's lead as client_reference_id, so that video is the one delivered clean.
            // This free video, clean: 10 € (user, 2026-12-01: the offer that sold, and the price the ads name).
            'limpo' => env('STRIPE_LINK_LIMPO', env('STRIPE_LINK_PRIMEIRO', 'https://buy.stripe.com/fZueVc1Qh7BEdZZ7TJcfK0b')),
            // 5 videos (metadata videos=5), offered with the free video next to the 10-pack.
            'pack5' => env('STRIPE_LINK_PACK5', ''),
            'pack10' => env('STRIPE_LINK_PACK10', ''),
            'pack20' => env('STRIPE_LINK_PACK20', ''),
            // Imoplanta (Payment Links with metadata imoveis=1|10|20, or extra=planta|video|ambos; the pages add
            // client_reference_id=imoplanta-<property id> so the webhook knows which property it pays for).
            'imoplanta1' => env('STRIPE_LINK_IMOPLANTA1', ''),
            'imoplanta5' => env('STRIPE_LINK_IMOPLANTA5', ''),
            'imoplanta10' => env('STRIPE_LINK_IMOPLANTA10', ''),
            'imoplanta20' => env('STRIPE_LINK_IMOPLANTA20', ''),
            'extra_planta' => env('STRIPE_LINK_EXTRA_PLANTA', ''),
            'extra_video' => env('STRIPE_LINK_EXTRA_VIDEO', ''),
            'extra_ambos' => env('STRIPE_LINK_EXTRA_AMBOS', ''),
            // Ferramentas IA (Payment Links with metadata videos_ia=1|10|20)
            // Black Friday 2026 (promocoes.black_friday): the same packs with 25% more credits, each with metadata
            // videos=<credits> and inclui_video=1 (bought from a free video, that video is delivered clean)
            'bf10' => env('STRIPE_LINK_BF10', ''),
            'bf20' => env('STRIPE_LINK_BF20', ''),
            'ia1' => env('STRIPE_LINK_IA1', ''),
            'ia10' => env('STRIPE_LINK_IA10', ''),
            'ia20' => env('STRIPE_LINK_IA20', ''),
        ],
    ],

    /*
    | Ferramentas IA: one photo (or a floor plan) → start and end frames the customer
    | approves → one Kling clip. Paid in video credits, each tool its own number (Pagamentos\Creditos).
    | Worst case per video (4 images + 3 clips) is ~4.50 € (10 s), ~6.60 € (construção, 15 s):
    | docs/superpowers/specs/2026-11-26-ferramentas-ia-design.md.
    */
    /*
    | Promotions. Black Friday 2026 (user, 2026-11-27): /black-friday, the free video as always, then only «este vídeo +
    | N»: the packs at the same prices with 25% more videos, whole videos only (user: "not like half a video"): 10 → 13
    | (12,5 rounded up), 20 → 25; a single video can't take 25% in whole videos, so it isn't in the promotion. Until Sunday.
    */
    'promocoes' => [
        // "Vídeo 100% gratuito" (organic Reels and Stories): the link /gratis-ig (or /gratis-fb) until 'ate';
        // the video comes with the watermark, and confirming the email (one tap, from the ready email) cleans it.
        'gratis' => [
            'campanha' => 'gratis-dez-2026',
            'ate' => env('GRATIS_ATE', '2026-12-06 23:59:59'),   // Europe/Lisbon: links followed after this get the usual offer
            'confirmar_dias' => 14,                              // how long the confirm link in the email works
        ],
        'black_friday' => [
            'ate' => env('BLACK_FRIDAY_ATE', '2026-11-30 23:59:59'),   // Europe/Lisbon
            'packs' => [
                'bf10' => ['creditos' => 13, 'antes' => 10, 'preco' => 10000],
                'bf20' => ['creditos' => 25, 'antes' => 20, 'preco' => 17500],
            ],
        ],
    ],

    'ferramentas' => [
        // One balance of video credits for everything (Pagamentos\Creditos): the AI tools are bought with the same packs as
        // the Imocena videos; each tool costs its own credits (Ferramentas::lista). Prices shown; the Payment Link charges.
        'packs' => [
            'avulso' => ['creditos' => 1, 'preco' => 2000],
            'pack10' => ['creditos' => 10, 'preco' => 10000],
            'pack20' => ['creditos' => 20, 'preco' => 17500],
        ],
        'editar_imagem' => 2,   // changes to the AI frame, per video (user, 2026-11-28)
        'refazer_video' => 1,   // new versions of the clip, per video (user, 2026-11-28)
        // The first AI video free for someone not yet registered (user, 2026-12-05), at most this many per IP a day.
        'gratis_por_ip' => (int) env('FERRAMENTAS_GRATIS_POR_IP', 2),
        // Who gets the "kie.ai out of credits" email (comma-separated); empty: every admin account
        'alertas_email' => env('ALERTAS_EMAIL', ''),
        // The photo check (Analista): a simple look at one photo, so the cheap vision model (Opus cost ~$0.20 a photo)
        'modelo_analise' => env('FERRAMENTAS_MODELO_ANALISE', 'claude-haiku-5-5'),
    ],

    /*
    | Imoplanta: house plans → interactive 3D model → planned shots → photoreal
    | images → walkthrough video. Sold per property (one credit each: compras.imoveis),
    | through Stripe Payment Links like the videos (stripe.links.imoplanta*). One
    | credit is spent when the property starts (before any AI work). The 3D model is
    | built in the customer's browser with three.js (resources/js/imoplanta/builder.js),
    | which also renders each planned shot and uploads it: the server (no GPU) only
    | runs the LLM and image-API steps. `custos` prices what each property really
    | costs (LLM per model in USD per 1M tokens [input, output, cached input], Stripe's
    | fee in EUR, the USD→EUR rate).
    */
    'imoplanta' => [
        'planos' => [
            // Prices shown on the pages; what is charged is the Payment Link's (stripe.links.imoplanta*).
            // shown only to who has fewer credits than a property's 5 (user, 2026-11-27): 1, 5 or 10, each with its credits
            'imoplanta1' => ['nome' => 'Imoplanta · 1 imóvel', 'imoveis' => 1, 'preco' => 5000],
            'imoplanta5' => ['nome' => 'Imoplanta · 5 imóveis', 'imoveis' => 5, 'preco' => (int) env('IMOPLANTA_PRECO_5', 22500)],
            'imoplanta10' => ['nome' => 'Imoplanta · 10 imóveis', 'imoveis' => 10, 'preco' => 40000],
        ],
        // Accounts that use Imoplanta as a normal customer, but at no cost: every price shows 0 € and nothing goes
        // to Stripe (comma-separated emails).
        'gratis' => array_values(array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', (string) env('IMOPLANTA_GRATIS', 'joaodiogocferreira@gmail.com'))))),
        // Step 4's add-ons, bought one at a time per property (cents, VAT included). Previews: the plan video's is
        // one demo GIF for everyone (public/imoplanta-demo/demo-planta.gif, no cost); the reel's is made when the
        // walkthrough is done, watermarked, and buying it as previewed only re-renders it without the mark.
        'previas' => (bool) env('IMOPLANTA_PREVIAS', true),
        'marca_previa' => 'PRÉ-VISUALIZAÇÃO',
        'extras' => [
            'planta' => ['nome' => 'Vídeo da planta 3D', 'preco' => (int) env('IMOPLANTA_PRECO_PLANTA', 1500)],
            'video' => ['nome' => 'Vídeo Imocena', 'preco' => (int) env('IMOPLANTA_PRECO_VIDEO', 1500)],
            'ambos' => ['nome' => 'Vídeo da planta 3D + Vídeo Imocena', 'preco' => (int) env('IMOPLANTA_PRECO_AMBOS', 2000)],
        ],
        // Who has Imoplanta and Ferramentas IA (the sidebar tabs and the pages; admins always): comma-separated emails, or * for everyone (default).
        'acesso' => array_values(array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', (string) env('IMOPLANTA_ACESSO', '*'))))),
        'refazer_3d' => 3,
        'refazer_imagem' => 2,
        'refazer_referencias' => 3,   // changes to the finishes board, and to each storey's 3D floor plan
        'max_plantas' => 8,
        'max_cameras' => (int) env('IMOPLANTA_MAX_CAMERAS', 10),
        'disk' => env('IMOPLANTA_DISK', 'local'),
        // The photo model: 'pro' = Nano Banana Pro at 2K (~$0.09/image, far more photographic),
        // 'edit' = Nano Banana edit (~$0.02/image; kept placeholder blocks and a CGI look in tests).
        'modelo_foto' => env('IMOPLANTA_MODELO_FOTO', 'pro'),
        // The model that reads the plans and applies 3D changes (e.g. claude-fable-5-2); empty = the clips model.
        'modelo_llm' => env('IMOPLANTA_MODELO_LLM'),
        'custos' => [
            'llm_mtok' => [
                'claude-opus' => [5.00, 25.00, 0.50],
                'claude-opus-5-5' => [4.00, 20.00, 0.20],
                'claude-fable' => [8.00, 40.00, 0.20],      // Fable 5.2 (5.1 / 5 were 10 / 50)
                'claude-mythos' => [8.00, 40.00, 0.20],
                'claude-sonnet' => [3.00, 15.00, 0.30],
                'claude-haiku' => [1.00, 5.00, 0.10],
                'gpt-4o-mini' => [0.15, 0.60, 0.075],
                'gpt-4o' => [2.50, 10.00, 1.25],
                'gemini' => [0.30, 2.50, 0.03],
                'deepseek' => [0.55, 2.19, 0.14],
                '*' => [5.00, 25.00, 0.50],
            ],
            'stripe_pct' => (float) env('IMOPLANTA_STRIPE_PCT', 1.5),
            'stripe_fixo' => (float) env('IMOPLANTA_STRIPE_FIXO', 0.25),
            'eur_por_usd' => (float) env('IMOPLANTA_EUR_POR_USD', 0.92),
        ],
    ],

    /*
    | Listing → clip importer (Animated Clips · "From a listing"). Voices are
    | European-Portuguese ElevenLabs voices, picked by the agent's gender.
    | Stability is the Creative (0) / Natural (0.5) / Robust (1) setting.
    | `takes` > 1 (was 3 on v3): Simão drifted between European and Brazilian accents
    | take to take on v3 (same settings as the website, where takes were redone by
    | hand), so the importer narrates several and the user picks one by ear.
    */
    'real_estate' => [
        'voices' => [
            // Simão on v4 sounds better than on v3 (which drifted Brazilian unless the text was in
            // paragraphs, ElevenLabsVoiceoverService::paragraphs). LISTING_MODEL_MALE=eleven_v3 to go back.
            'm' => ['voice_id' => env('LISTING_VOICE_MALE', 'SgbHvexvdPuvqzNjvbPM'), 'model' => env('LISTING_MODEL_MALE', 'eleven_v4'), 'stability' => 0.5, 'takes' => 1],
            'f' => ['voice_id' => env('LISTING_VOICE_FEMALE', 'MTAejQCmgXMzsj4Dgq5O'), 'model' => env('LISTING_MODEL_FEMALE', 'eleven_v4')],
        ],
        'music' => env('LISTING_MUSIC', 'upbeat-corporate.mp3'),
        'music_volume' => 0.1,
        // The music alone over a beat-synced opening, before the voice (it eases down to music_volume).
        'opening_music_volume' => 0.7,
        // Walkthrough → reel: the Kling first+last-frame model that modernises
        // each room, and how many rooms get one (each is a paid video).
        'property' => [
            'video_model' => env('PROPERTY_VIDEO_MODEL', 'kling-3.0/video'),
            'max_rooms' => (int) env('PROPERTY_MAX_ROOMS', 5),
            // Kling's own audio: the sounds of the new things arriving, mixed under the music.
            'sound' => (bool) env('PROPERTY_KLING_SOUND', true),
        ],
    ],

    'update' => [
        'version' => env('APP_VERSION', 'dev'),
        'image' => env('APP_IMAGE', 'ghcr.io/jdportugal/contentmachine'),
        'watchtower_url' => env('WATCHTOWER_URL'),
        'watchtower_token' => env('WATCHTOWER_TOKEN'),
    ],
];
