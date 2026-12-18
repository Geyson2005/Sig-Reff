<?php

namespace App\Services;

use App\Models\RegistroAuditoria;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ServicioRegistroAuditoria
{
    public static function registrar(
        string $accion,
        string $tipoModelo,
        int $modeloId,
        ?int $productoId = null,
        ?string $campoModificado = null,
        ?string $valorAnterior = null,
        ?string $valorNuevo = null
    ): RegistroAuditoria {
        return RegistroAuditoria::create([
            'usuario_id' => Auth::id(),
            'accion' => $accion,
            'tipo_modelo' => $tipoModelo,
            'modelo_id' => $modeloId,
            'producto_id' => $productoId,
            'campo_modificado' => $campoModificado,
            'valor_anterior' => $valorAnterior,
            'valor_nuevo' => $valorNuevo,
            'direccion_ip' => Request::ip(),
            'agente_usuario' => Request::userAgent(),
        ]);
    }

    public static function registrarCambios(
        string $tipoModelo,
        int $modeloId,
        array $camposModificados,
        array $valoresOriginales,
        array $valoresNuevos,
        ?int $productoId = null,
        string $accion = 'update'
    ): void {
        foreach ($camposModificados as $campo) {
            self::registrar(
                accion: $accion,
                tipoModelo: $tipoModelo,
                modeloId: $modeloId,
                productoId: $productoId,
                campoModificado: $campo,
                valorAnterior: (string) ($valoresOriginales[$campo] ?? ''),
                valorNuevo: (string) ($valoresNuevos[$campo] ?? '')
            );
        }
    }
}