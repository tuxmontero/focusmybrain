<?php

namespace Database\Seeders;

use App\Models\Quote;
use Illuminate\Database\Seeder;

class QuoteSeeder extends Seeder
{
    /**
     * Frases originales, sin autor. No se atribuyen a personas reales.
     */
    public function run(): void
    {
        $quotes = [
            'Empieza pequeño; lo importante es empezar.',
            'La constancia gana a la motivación.',
            'Un paso hecho hoy vale más que diez planes.',
            'No necesitas terminar todo, solo el siguiente paso.',
            'Vuelve a lo tuyo; la idea puede esperar.',
            'El progreso también se construye descansando.',
            'Hazlo despacio, pero hazlo.',
            'Cada bloque cuenta, aunque no salga perfecto.',
            'La disciplina es recordar lo que quieres.',
            'Si te pierdes, mira solo el paso de ahora.',
        ];

        foreach ($quotes as $text) {
            Quote::query()->firstOrCreate(
                ['text' => $text],
                ['author' => null, 'is_active' => true, 'weight' => 1],
            );
        }
    }
}
