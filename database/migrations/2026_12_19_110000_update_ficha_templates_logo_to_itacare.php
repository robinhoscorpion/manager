<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Identidade visual: a ficha de atendimento passa a usar a logo Itacaré Vacation Club
 * (gaivota, sol, montanha e onda), em public/images/logo-ficha.png.
 */
return new class extends Migration
{
    private const OLD_SRC = '/images/custom-logo.png';
    private const NEW_SRC = '/images/logo-ficha.png';

    public function up(): void
    {
        $this->swap(self::OLD_SRC, self::NEW_SRC);
    }

    public function down(): void
    {
        $this->swap(self::NEW_SRC, self::OLD_SRC);
    }

    private function swap(string $from, string $to): void
    {
        DB::table('ficha_templates')
            ->where('content', 'like', '%' . $from . '%')
            ->orderBy('id')
            ->each(function ($t) use ($from, $to) {
                DB::table('ficha_templates')->where('id', $t->id)->update([
                    'content' => str_replace('src="' . $from . '"', 'src="' . $to . '"', $t->content),
                ]);
            });
    }
};
