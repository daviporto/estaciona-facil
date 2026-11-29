<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AppTest extends TestCase
{
    public function test_a_raiz_redireciona_para_o_app(): void
    {
        $this->get('/')->assertRedirect('/app/');
        $this->get('/app')->assertRedirect('/app/');
    }

    public function test_os_arquivos_do_pwa_estao_publicados(): void
    {
        $arquivos = [
            'index.html',
            'app.js',
            'manifest.json',
            'sw.js',
            'css/tokens.css',
            'css/layout.css',
            'css/components.css',
            'css/home.css',
            'css/auth.css',
            'css/areas.css',
            'css/session.css',
            'css/account.css',
            'css/utilities.css',
            'js/core/api.js',
            'js/core/state.js',
            'js/services/data.js',
            'js/ui/screens.js',
            'icon-192.png',
            'icon-512.png',
            'maskable-512.png',
        ];

        foreach ($arquivos as $arquivo) {
            $this->assertFileExists(public_path('app/'.$arquivo));
        }

        $manifest = json_decode(
            file_get_contents(public_path('app/manifest.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $this->assertSame('Estaciona Fácil', $manifest['name']);
        $this->assertSame('/app/', $manifest['start_url']);
        $this->assertSame('/app/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertNotEmpty($manifest['icons']);

        $this->assertGreaterThanOrEqual(9, count(glob(public_path('app/css/*.css'))));
        $this->assertGreaterThanOrEqual(20, count(File::allFiles(public_path('app/js'))));
    }
}
