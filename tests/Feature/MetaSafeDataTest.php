<?php

namespace Tests\Feature;

use App\Models\TrackingEvent;
use App\Services\Meta\SafeData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MetaSafeDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1], 200)]);
    }

    private function send(string $name, int $productId): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/t/event', ['event_name' => $name, 'event_id' => 'test.'.Str::uuid(), 'product_id' => $productId,
            'source_url' => 'http://localhost/?utm_campaign=Psoriasis+Dhaka&fbclid=IwAR0abcdefghij'])->assertOk();
    }

    public function test_only_standard_events_reach_meta(): void
    {
        $p = $this->seedStore();
        $custom = ['ReturningVisitor', 'SectionView', 'VideoProgress', 'CTAClick', 'IncompleteOrder'];
        $this->enableMeta(array_fill_keys(array_map(fn ($e) => 'meta.event.'.$e, $custom), true)); // even when still switched on in old settings
        foreach ($custom as $e) {
            $this->postJson('/t/event', ['event_name' => $e, 'event_id' => 'test.'.Str::uuid(), 'product_id' => $p->id,
                'source_url' => 'http://localhost/', 'params' => ['section' => 'hero']])->assertStatus(422);
        }
        $this->assertSame(0, TrackingEvent::count());

        $html = $this->get('/')->assertOk()->getContent();
        foreach ($custom as $e) {
            $this->assertStringNotContainsString('"'.$e.'"', $html);
        }
        $this->assertStringNotContainsString('trackCustom', file_get_contents(public_path('js/landing.js')).file_get_contents(public_path('js/tracker.js')));

        $this->send('ViewContent', $p->id)->assertJson(['queued' => true]);
        $this->assertSame('ViewContent', TrackingEvent::sole()->event_name);
        $this->assertSame(['PageView', 'ViewContent', 'AddToCart', 'InitiateCheckout', 'Purchase'], \App\Services\Meta\MetaTracker::EVENTS);
    }

    public function test_purchase_has_value_and_matching_but_no_health_words_or_campaign_url(): void
    {
        $p = $this->seedStore();
        $p->update(['name' => 'Psoriasis Care Combo']);
        $this->enableMeta();
        $this->get('/?utm_campaign=Psoriasis+Dhaka&fbclid=IwAR0abcdefghij')->assertOk()->assertSee('"metaName":null', false);
        $url = $this->postJson('/checkout', $this->checkoutPayload($p))->assertOk()->json('redirect');

        $e = TrackingEvent::where('event_name', 'Purchase')->sole()->payload;
        $this->assertStringNotContainsStringIgnoringCase('psoria', json_encode($e));
        $this->assertArrayNotHasKey('content_name', $e['custom_data']);
        $this->assertGreaterThan(0, $e['custom_data']['value']);
        $this->assertNotEmpty($e['user_data']['fbc']);
        $this->assertNotEmpty($e['user_data']['ph']);

        $html = $this->get($url)->assertOk()->getContent();
        $this->assertStringContainsString("'autoConfig', false", $html);
        preg_match('/var cfg = (.*);/', $html, $m);
        $this->assertStringNotContainsStringIgnoringCase('psoria', $m[1]);
    }

    public function test_word_filter(): void
    {
        $this->assertSame('Scalp Care Combo', SafeData::text('Scalp Care Combo'));
        $this->assertSame('Dermafis Combo', SafeData::text('Dermafis Combo'));
        foreach (['Infection Healer', 'সোরিয়াসিস কম্বো', 'Fungal care', 'খুশকি'] as $t) {
            $this->assertNull(SafeData::text($t), $t);
        }
        $this->assertSame('https://x.com/', SafeData::url('https://x.com/?utm_campaign=a#b'));
    }
}
