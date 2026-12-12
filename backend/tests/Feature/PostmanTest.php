<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;

class PostmanTest extends TestCase
{
    public function test_solicitudes_coinciden_con_las_rutas_de_laravel(): void
    {
        $archivo = base_path('../postman/GLAMORA.postman_collection.json');
        $coleccion = json_decode(file_get_contents($archivo), true, flags: JSON_THROW_ON_ERROR);
        $variables = array_column($coleccion['variable'], 'value', 'key');
        foreach (['password', 'token'] as $secreto) {
            $this->assertEmpty($variables[$secreto]);
        }
        $pendientes = $coleccion['item'];
        while ($item = array_pop($pendientes)) {
            if (isset($item['item'])) {
                array_push($pendientes, ...$item['item']);
                continue;
            }
            $peticion = $item['request'];
            $url = $peticion['url']['raw'] ?? $peticion['url'];
            $ruta = str_replace('{{base_url}}', '', explode('?', $url)[0]);
            $ruta = preg_replace('/\{\{\w+\}\}/', '1', $ruta);
            $metodo = $peticion['method'];
            foreach ($peticion['body']['formdata'] ?? [] as $campo) {
                if ($campo['key'] === '_method') {
                    $metodo = $campo['value'];
                }
            }
            $match = app('router')->getRoutes()->match(Request::create($ruta, $metodo));
            $this->assertStringStartsWith('api/v1/', $match->uri(), $url);
            if ($ruta !== '/api/v1/login') {
                $this->assertContains('auth:sanctum', $match->middleware(), $url);
            }
        }
    }
}
