<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Meta blocks websites associated with medical conditions: no public page may name one. */
class CosmeticContentTest extends TestCase
{
    use RefreshDatabase;

    private const MEDICAL = '/psoriasis|infection|fung(al|us)|eczema|সোরিয়াসিস|সোরিয়াসিস|ইনফেকশন|ফাঙ্গাল|ফাংগাল|একজিমা|দাউদ|চর্মরোগ|চুলকানি|জ্বালাপোড়া|লক্ষণ|specialist|problem\d\.webp|S1hsY1Xqlfk|lQCJ1CFmtpY|sN00O873pys|caxQchGIop4|DX5xse-KZA8|ezxMXv4qs2k/iu';

    public function test_public_pages_name_no_condition(): void
    {
        $p = $this->seedStore();
        $order = $this->postJson('/checkout', $this->checkoutPayload($p))->assertOk()->json('redirect');
        foreach (['/', '/page/privacy', '/page/terms', '/page/refund', $order] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(0, preg_match(self::MEDICAL, $html, $m), $url.': '.($m[0] ?? ''));
        }
        $this->get('/page/privacy')->assertSee('আমরা যে তথ্য নিই');
    }

    public function test_every_picture_on_the_page_exists(): void
    {
        $this->seedStore();
        preg_match_all('~images/[\w/\-]+\.(?:webp|svg|png)~', $this->get('/')->getContent(), $m);
        $this->assertNotEmpty($m[0]);
        foreach (array_unique($m[0]) as $f) {
            $this->assertFileExists(public_path($f));
        }
    }

    public function test_migration_replaces_only_medical_text(): void
    {
        $p = $this->seedStore();
        $p->update(['meta_title' => 'Psorix — সোরিয়াসিস নিয়ে আর লজ্জা নয়।', 'meta_description' => 'Infection Cleaner', 'short_description' => 'My own text']);
        (require database_path('migrations/2026_12_18_000100_cosmetic_product_text.php'))->up();
        $p = Product::first();
        $this->assertSame('Psorix — স্ক্যাল্প ও চুলের প্রতিদিনের যত্ন', $p->meta_title);
        $this->assertStringContainsString('Scalp Wash', $p->meta_description);
        $this->assertSame('My own text', $p->short_description);
    }
}
