<?php

namespace App\Services;

use App\Exceptions\ExcepcionCapacidadExcedida;
use App\Models\Pedido;
use App\Models\Ruta as RutaEntrega;
use App\Models\PedidoRuta;
use App\Models\Camion;
use App\Models\Usuario;
use App\Models\ComprobanteEntrega;
use App\Support\ComprobacionCapacidad;
use App\Support\Carga;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ServicioRuta
{
    
    public function create(array $datos): RutaEntrega
    {
        return DB::transaction(function () use ($datos) {
            // Se bloquea el camión: dos creaciones simultáneas para el mismo día se ordenan.
            $camion = Camion::query()->whereKey($datos['camion_id'])->lockForUpdate()->firstOrFail();

            if ($camion->estado === 'mantenimiento') {
                throw new DomainException("El camión {$camion->placa} está en mantenimiento y no se puede usar.");
            }

            $fecha = (string) $datos['fecha_ruta'];
            $this->comprobarCamionDisponible($camion, $fecha);

            $choferId = $datos['chofer_id'] ?? null;

            // Sin chofer elegido, se propone el chofer por defecto del camión si sigue activo.
            if (! $choferId && $camion->chofer_predeterminado_id) {
                $choferId = Usuario::query()
                    ->whereKey($camion->chofer_predeterminado_id)
                    ->where('rol', 'chofer')
                    ->where('esta_activo', true)
                    ->value('id');
            }

            $ruta = RutaEntrega::create([
                'camion_id' => $camion->id,
                'chofer_id' => $choferId ?: null,
                'fecha_ruta' => $fecha,
                'estado' => 'planificada',
            ]);

            ServicioRegistroAuditoria::registrar(
                accion: 'ruta_creada',
                tipoModelo: 'Route',
                modeloId: $ruta->id,
                campoModificado: 'camion',
                valorNuevo: sprintf('%s: camión %s, %s', $ruta->codigo, $camion->placa, Carbon::parse($fecha)->format('d/m/Y'))
            );

            return $ruta;
        });
    }

    
    public function update(RutaEntrega $ruta, array $datos): RutaEntrega
    {
        return DB::transaction(function () use ($ruta, $datos) {
            $ruta = $this->bloquearRutaPlanificada($ruta);

            $fechaNueva = Carbon::parse((string) $datos['fecha_ruta'])->toDateString();
            $choferNuevo = ($datos['chofer_id'] ?? null) ?: null;

            if ($fechaNueva !== $ruta->fecha_ruta->toDateString()) {
                $camion = Camion::query()->whereKey($ruta->camion_id)->lockForUpdate()->firstOrFail();
                $this->comprobarCamionDisponible($camion, $fechaNueva, $ruta->id);
            }

            $fechaAnterior = $ruta->fecha_ruta->toDateString();
            $choferAnterior = $ruta->chofer_id;

            $ruta->update(['fecha_ruta' => $fechaNueva, 'chofer_id' => $choferNuevo]);

            if ($fechaAnterior !== $fechaNueva) {
                ServicioRegistroAuditoria::registrar('ruta_actualizada', 'Route', $ruta->id, null, 'fecha_ruta', $fechaAnterior, $fechaNueva);
            }

            if ((int) $choferAnterior !== (int) $choferNuevo) {
                ServicioRegistroAuditoria::registrar('ruta_actualizada', 'Route', $ruta->id, null, 'chofer_id', $choferAnterior === null ? null : (string) $choferAnterior, $choferNuevo === null ? null : (string) $choferNuevo);
            }

            return $ruta;
        });
    }

    
    public function asignar(RutaEntrega $ruta, Pedido $pedido): RutaEntrega
    {
        return DB::transaction(function () use ($ruta, $pedido) {
            // Primero la ruta y luego el pedido: siempre el mismo orden, para no bloquearse entre dos usuarios.
            $ruta = $this->bloquearRutaPlanificada($ruta);

            if ($ruta->camion->estado === 'mantenimiento') {
                throw new DomainException("El camión {$ruta->camion->placa} está en mantenimiento: no se pueden asignar pedidos.");
            }

            $pedido = Pedido::query()->whereKey($pedido->id)->lockForUpdate()->with('detalles.producto')->firstOrFail();

            if ($pedido->estado !== 'aprobado') {
                throw new DomainException("El pedido {$pedido->codigo} no está disponible para asignar (estado actual: {$pedido->etiqueta_estado}).");
            }

            if ($pedido->pedidosRuta()->exists()) {
                throw new DomainException("El pedido {$pedido->codigo} ya está asignado a otra ruta.");
            }

            $utilizado = $this->unidadesUtilizadas($ruta);
            $agregar = $pedido->unidadesCarga();

            $comprobacion = ComprobacionCapacidad::evaluar(
                $utilizado['peso'],
                $utilizado['volumen'],
                $agregar['peso'],
                $agregar['volumen'],
                Carga::unidadesPeso($ruta->camion->peso_maximo_kg),
                Carga::unidadesVolumen($ruta->camion->volumen_maximo_m3)
            );

            if (! $comprobacion->cabe()) {
                throw new ExcepcionCapacidadExcedida($comprobacion, $comprobacion->describir($pedido->codigo, $ruta->codigo, $ruta->camion->placa));
            }

            PedidoRuta::create([
                'ruta_id' => $ruta->id,
                'pedido_id' => $pedido->id,
                'orden_secuencia' => ((int) PedidoRuta::query()->where('ruta_id', $ruta->id)->max('orden_secuencia')) + 1,
            ]);

            $pedido->update(['estado' => 'en_ruta']);

            $this->actualizarTotales($ruta);

            ServicioRegistroAuditoria::registrar(
                accion: 'pedido_asignado',
                tipoModelo: 'Pedido',
                modeloId: $pedido->id,
                campoModificado: 'estado',
                valorAnterior: 'aprobado',
                valorNuevo: "in_route ({$ruta->codigo})"
            );

            return $ruta;
        });
    }

    
    public function desasignar(RutaEntrega $ruta, Pedido $pedido): RutaEntrega
    {
        return DB::transaction(function () use ($ruta, $pedido) {
            $ruta = $this->bloquearRutaPlanificada($ruta);
            $pedido = Pedido::query()->whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            $vinculo = PedidoRuta::query()->where('ruta_id', $ruta->id)->where('pedido_id', $pedido->id)->first();

            if ($vinculo === null) {
                throw new DomainException("El pedido {$pedido->codigo} no pertenece a la ruta {$ruta->codigo}.");
            }

            $vinculo->delete();
            $pedido->update(['estado' => 'aprobado']);

            $this->actualizarTotales($ruta);

            ServicioRegistroAuditoria::registrar(
                accion: 'pedido_desasignado',
                tipoModelo: 'Pedido',
                modeloId: $pedido->id,
                campoModificado: 'estado',
                valorAnterior: "in_route ({$ruta->codigo})",
                valorNuevo: 'aprobado'
            );

            return $ruta;
        });
    }

    
    public function cancelar(RutaEntrega $ruta): RutaEntrega
    {
        return DB::transaction(function () use ($ruta) {
            $ruta = $this->bloquearRutaPlanificada($ruta);

            $pedidoIds = PedidoRuta::query()->where('ruta_id', $ruta->id)->pluck('pedido_id')->all();

            // Se bloquean en orden de id para no cruzarse con otra operación.
            $pedidos = Pedido::query()->whereIn('id', $pedidoIds)->orderBy('id')->lockForUpdate()->get();

            foreach ($pedidos as $pedido) {
                if ($pedido->estado === 'en_ruta') {
                    $pedido->update(['estado' => 'aprobado']);
                }
            }

            PedidoRuta::query()->where('ruta_id', $ruta->id)->delete();

            $ruta->update(['estado' => 'cancelado', 'peso_actual_kg' => 0, 'volumen_actual_m3' => 0]);

            ServicioRegistroAuditoria::registrar(
                accion: 'ruta_cancelada',
                tipoModelo: 'Route',
                modeloId: $ruta->id,
                campoModificado: 'estado',
                valorAnterior: 'planificada',
                valorNuevo: sprintf('cancelled (%d pedido(s) liberados)', count($pedidoIds))
            );

            return $ruta;
        });
    }

    
    public function resumen(RutaEntrega $ruta): array
    {
        $ruta->loadMissing('camion');

        $utilizado = $this->unidadesUtilizadas($ruta);
        $pesoMaximo = Carga::unidadesPeso($ruta->camion->peso_maximo_kg);
        $volumenMaximo = Carga::unidadesVolumen($ruta->camion->volumen_maximo_m3);

        return [
            'peso' => [
                'utilizado' => $utilizado['peso'],
                'maximo' => $pesoMaximo,
                'porcentaje' => ComprobacionCapacidad::porcentaje($utilizado['peso'], $pesoMaximo),
                'etiqueta_utilizado' => Carga::formatear(Carga::pesoKg($utilizado['peso'])),
                'etiqueta_maximo' => Carga::formatear(Carga::pesoKg($pesoMaximo)),
                'etiqueta_restante' => Carga::formatear(Carga::pesoKg(max(0, $pesoMaximo - $utilizado['peso']))),
            ],
            'volumen' => [
                'utilizado' => $utilizado['volumen'],
                'maximo' => $volumenMaximo,
                'porcentaje' => ComprobacionCapacidad::porcentaje($utilizado['volumen'], $volumenMaximo),
                'etiqueta_utilizado' => Carga::formatear(Carga::volumenM3($utilizado['volumen']), 4),
                'etiqueta_maximo' => Carga::formatear(Carga::volumenM3($volumenMaximo), 4),
                'etiqueta_restante' => Carga::formatear(Carga::volumenM3(max(0, $volumenMaximo - $utilizado['volumen'])), 4),
            ],
        ];
    }

    
    public function pedidosAsignados(RutaEntrega $ruta): Collection
    {
        $comprobantes = ComprobanteEntrega::query()->where('ruta_id', $ruta->id)->get()->keyBy('pedido_id');

        return PedidoRuta::query()
            ->where('ruta_id', $ruta->id)
            ->with(['pedido.cliente', 'pedido.detalles.producto'])
            ->orderBy('orden_secuencia')
            ->orderBy('id')
            ->get()
            ->map(function (PedidoRuta $vinculo) use ($comprobantes) {
                $carga = $vinculo->pedido->unidadesCarga();

                return [
                    'pedido' => $vinculo->pedido,
                    'secuencia' => $vinculo->orden_secuencia,
                    'peso_kg' => Carga::pesoKg($carga['peso']),
                    'volumen_m3' => Carga::volumenM3($carga['volumen']),
                    'estado_entrega' => $vinculo->estado_entrega,
                    'entregado_en' => $vinculo->entregado_en,
                    'comprobante' => $comprobantes->get($vinculo->pedido_id),
                ];
            });
    }

    public function pedidosDisponibles(array $resumen): Collection
    {
        return Pedido::query()
            ->aprobado()
            ->whereDoesntHave('pedidosRuta')
            ->with(['cliente', 'detalles.producto'])
            ->orderBy('aprobado_en')
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(function (Pedido $pedido) use ($resumen) {
                $carga = $pedido->unidadesCarga();

                $comprobacion = ComprobacionCapacidad::evaluar(
                    $resumen['peso']['utilizado'],
                    $resumen['volumen']['utilizado'],
                    $carga['peso'],
                    $carga['volumen'],
                    $resumen['peso']['maximo'],
                    $resumen['volumen']['maximo']
                );

                return [
                    'pedido' => $pedido,
                    'peso_kg' => Carga::pesoKg($carga['peso']),
                    'volumen_m3' => Carga::volumenM3($carga['volumen']),
                    'cabe' => $comprobacion->cabe(),
                    'etiqueta_exceso_peso' => $comprobacion->excedePeso() ? Carga::formatear(Carga::pesoKg($comprobacion->excesoPeso())) : null,
                    'etiqueta_exceso_volumen' => $comprobacion->excedeVolumen() ? Carga::formatear(Carga::volumenM3($comprobacion->excesoVolumen()), 4) : null,
                ];
            });
    }

    private function actualizarTotales(RutaEntrega $ruta): void
    {
        $utilizado = $this->unidadesUtilizadas($ruta);

        $ruta->update([
            'peso_actual_kg' => round(Carga::pesoKg($utilizado['peso']), 2),
            'volumen_actual_m3' => round(Carga::volumenM3($utilizado['volumen']), 3),
        ]);
    }

    
    private function unidadesUtilizadas(RutaEntrega $ruta): array
    {
        $peso = 0;
        $volumen = 0;

        $pedidos = Pedido::query()
            ->whereIn('id', PedidoRuta::query()->where('ruta_id', $ruta->id)->select('pedido_id'))
            ->with('detalles.producto')
            ->get();

        foreach ($pedidos as $pedido) {
            $carga = $pedido->unidadesCarga();
            $peso += $carga['peso'];
            $volumen += $carga['volumen'];
        }

        return ['peso' => $peso, 'volumen' => $volumen];
    }

    private function bloquearRutaPlanificada(RutaEntrega $ruta): RutaEntrega
    {
        $bloqueado = RutaEntrega::query()->whereKey($ruta->id)->lockForUpdate()->with('camion')->firstOrFail();

        if ($bloqueado->estado !== 'planificada') {
            throw new DomainException("La ruta {$bloqueado->codigo} ya no admite cambios (estado actual: {$bloqueado->etiqueta_estado}).");
        }

        return $bloqueado;
    }

    private function comprobarCamionDisponible(Camion $camion, string $fecha, ?int $ignorarRutaId = null): void
    {
        $conflicto = RutaEntrega::query()
            ->where('camion_id', $camion->id)
            ->whereDate('fecha_ruta', $fecha)
            ->activo()
            ->when($ignorarRutaId !== null, fn ($consulta) => $consulta->where('id', '!=', $ignorarRutaId))
            ->first();

        if ($conflicto !== null) {
            throw new DomainException(sprintf(
                'El camión %s ya tiene la ruta %s para el %s.',
                $camion->placa,
                $conflicto->codigo,
                Carbon::parse($fecha)->format('d/m/Y')
            ));
        }
    }
}