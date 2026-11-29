<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * បញ្ចូល category ស្ទួន "Networking & Security" ទៅក្នុង "Network & Security"។
 * វគ្គទាំងអស់ត្រូវបានផ្លាស់ទៅ category ដើម មុនពេលលុប row ស្ទួន — គ្មានវគ្គណាបាត់ទេ។
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicate = DB::table('categories')->where('slug', 'networking-security')->first();
        if (! $duplicate) {
            return;
        }

        $main = DB::table('categories')->where('slug', 'network-security')->first();
        if (! $main) {
            // គ្មាន category ដើម — គ្រាន់តែប្តូរឈ្មោះ row ស្ទួន
            DB::table('categories')->where('id', $duplicate->id)
                ->update(['name' => 'Network & Security', 'slug' => 'network-security']);

            return;
        }

        DB::table('courses')->where('category_id', $duplicate->id)->update(['category_id' => $main->id]);
        DB::table('categories')->where('id', $duplicate->id)->delete();
    }

    public function down(): void
    {
        // មិនអាចបំបែកវិញបានទេ
    }
};
