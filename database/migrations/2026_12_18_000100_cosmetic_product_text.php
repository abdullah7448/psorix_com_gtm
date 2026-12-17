<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Page title and descriptions without a medical condition. Text edited in the admin stays unless it names one. */
    public function up(): void
    {
        $text = [
            'short_description' => 'স্ক্যাল্প ও চুলের প্রতিদিনের যত্নে ভেষজ উপাদানের কম্বো।',
            'meta_title' => 'Psorix — স্ক্যাল্প ও চুলের প্রতিদিনের যত্ন',
            'meta_description' => 'Scalp Care Combo: Scalp Wash + Scalp Tonic, ৪৫টির বেশি প্রাকৃতিক উপাদান। BCSIR ল্যাবে পরীক্ষিত, BSTI অনুমোদিত। ক্যাশ অন ডেলিভারি।',
        ];
        foreach ($text as $column => $new) {
            DB::table('products')->where(function ($q) use ($column) {
                foreach (['সোরিয়াসিস', 'সোরিয়াসিস', 'psoriasis', 'infection', 'ইনফেকশন'] as $word) {
                    $q->orWhere($column, 'like', "%{$word}%");
                }
            })->update([$column => $new]);
        }
    }

    public function down(): void {}
};
