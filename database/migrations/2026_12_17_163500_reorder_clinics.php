<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->apply([
            'marg' => 1,
            'khosous' => 2,
            'obour' => 3,
            'heliopolis' => 4,
            'tagamoa' => 5,
        ]);
    }

    public function down(): void
    {
        $this->apply([
            'heliopolis' => 1,
            'tagamoa' => 2,
            'obour' => 3,
            'marg' => 4,
            'khosous' => 5,
        ]);
    }

    /**
     * @param  array<string, int>  $order
     */
    private function apply(array $order): void
    {
        foreach ($order as $slug => $sort) {
            DB::table('clinics')->where('slug', $slug)->update(['sort' => $sort]);
        }
    }
};
