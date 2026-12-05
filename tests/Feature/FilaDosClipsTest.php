<?php

namespace Tests\Feature;

use App\Jobs\Clips\ImportListingJob;
use App\Jobs\Clips\RenderEffectSampleJob;
use App\Jobs\Clips\RenderJob;
use App\Jobs\Clips\TranscribeJob;
use App\Services\Clips\Store\ClipRecord;
use App\Services\RealEstate\ListingImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Customers' videos never wait behind each other's slow steps, a render, or an outreach batch. */
class FilaDosClipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_video_runs_on_default_and_its_render_on_the_render_queue(): void
    {
        Queue::fake();
        $clip = app(ListingImport::class)->start('https://www.remax.pt/pt/imoveis/apartamento-t2/123456', ['free_lead' => true]);

        Queue::assertPushedOn('default', ImportListingJob::class);
        TranscribeJob::dispatch($clip->id);
        Queue::assertPushedOn('default', TranscribeJob::class);
        RenderJob::dispatch($clip->id);
        Queue::assertPushedOn('render', RenderJob::class);
    }

    public function test_an_outreach_batch_goes_behind_customers(): void
    {
        Queue::fake();
        $clip = app(ListingImport::class)->start('https://www.century21.pt/ref/C0500-00238', ['fila' => 'bulk']);

        Queue::assertPushedOn('default-bulk', ImportListingJob::class);
        RenderJob::dispatch($clip->id);
        Queue::assertPushedOn('render-bulk', RenderJob::class);
    }

    public function test_a_job_that_names_its_own_queue_keeps_it(): void
    {
        Queue::fake();
        RenderEffectSampleJob::dispatch('efeito', 'texto', [], '9:16');
        Queue::assertPushedOn('previews', RenderEffectSampleJob::class);
    }

    public function test_each_stage_is_timed(): void
    {
        Queue::fake();
        $this->travelTo('2026-12-05 10:00:00');
        $clip = app(ListingImport::class)->start('https://www.remax.pt/pt/imoveis/apartamento-t2/123456');
        $this->travelTo('2026-12-05 10:02:00');
        $clip->update(['status' => ClipRecord::STATUS_TRANSCRIBING]);
        $clip->update(['status' => ClipRecord::STATUS_TRANSCRIBING, 'error' => null]);   // same stage: not a new mark
        $this->travelTo('2026-12-05 10:07:00');
        $clip->update(['status' => ClipRecord::STATUS_RENDERING]);

        $tempos = $clip->refresh()->meta['tempos'];
        $this->assertSame(['importing', 'transcribing', 'rendering'], array_column($tempos, 0));
        $this->assertSame(300, strtotime($tempos[2][1]) - strtotime($tempos[1][1]));
    }
}
