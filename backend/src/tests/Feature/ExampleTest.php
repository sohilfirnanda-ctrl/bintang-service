<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Halaman utama membuka aplikasi web Bintang Service. */
class ExampleTest extends TestCase
{
    public function test_halaman_utama_mengarah_ke_aplikasi(): void
    {
        $this->get('/')->assertRedirect('/app/index.html');
    }
}
