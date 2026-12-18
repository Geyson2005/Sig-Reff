<?php

namespace App\Console\Commands;

use App\Exceptions\ExcepcionProcesamientoIa;
use App\Models\Cliente;
use App\Models\Producto;
use App\Services\Ia\InterpreteTextoPedido;
use App\Services\Ia\ServicioOcrVision;
use App\Services\ServicioCapturaPedido;
use Illuminate\Console\Command;

class ProbarIa extends Command
{
    protected $signature = 'ia:probar
                            {archivo? : Ruta de una imagen (JPG, PNG, WEBP) o de un PDF}
                            {--texto= : Mensaje de texto de un pedido}
                            {--cliente= : ID de un cliente; si se indica, crea el pedido pendiente de revisión}';

    protected $description = 'Prueba la lectura (Google Cloud Vision) y la interpretación (Claude) de un pedido, sin usar WhatsApp';

    public function handle(ServicioOcrVision $ocr, InterpreteTextoPedido $interprete, ServicioCapturaPedido $captura): int
    {
        $rutaArchivo = $this->argument('archivo');
        $texto = $this->option('texto');

        if (($rutaArchivo === null) === ($texto === null)) {
            $this->error('Indica un archivo o un --texto (solo uno de los dos).');

            return self::FAILURE;
        }

        $cliente = null;

        if ($this->option('cliente') !== null) {
            $cliente = Cliente::query()->activo()->find((int) $this->option('cliente'));

            if ($cliente === null) {
                $this->error('No existe un cliente activo con ese ID.');

                return self::FAILURE;
            }
        }

        $bytes = null;
        $mime = null;

        if ($rutaArchivo !== null) {
            if (! is_file($rutaArchivo) || ! is_readable($rutaArchivo)) {
                $this->error("No se puede leer el archivo: {$rutaArchivo}");

                return self::FAILURE;
            }

            $bytes = (string) file_get_contents($rutaArchivo);
            $mime = ServicioCapturaPedido::detectarMime($bytes);

            if ($mime === null) {
                $this->error('El archivo no es una imagen JPG, PNG o WEBP ni un PDF.');

                return self::FAILURE;
            }
        }

        try {
            return $cliente !== null
                ? $this->crearPedido($captura, $cliente, $bytes, $mime, $texto)
                : $this->previsualizar($ocr, $interprete, $bytes, $mime, $texto);
        } catch (ExcepcionProcesamientoIa $excepcion) {
            $this->error('Falló un servicio de IA: ' . $excepcion->getMessage());

            return self::FAILURE;
        }
    }

    private function previsualizar(ServicioOcrVision $ocr, InterpreteTextoPedido $interprete, ?string $bytes, ?string $mime, ?string $texto): int
    {
        if ($bytes !== null) {
            $inicio = hrtime(true);
            $lectura = $ocr->leer($bytes, (string) $mime);
            $ocrSegundos = (hrtime(true) - $inicio) / 1_000_000_000;

            $this->line('— Texto leído por Google Cloud Vision —');
            $this->line($lectura['text'] !== '' ? $lectura['text'] : '(no se encontró texto)');
            $this->newLine();
            $this->line(sprintf(
                'Tiempo del OCR: %.2f s %s',
                $ocrSegundos,
                $ocrSegundos < 3 ? '(cumple RNF.02: menos de 3 s)' : '(NO cumple RNF.02: supera los 3 s)'
            ));

            if ($lectura['truncado']) {
                $this->warn('El PDF tiene más de ' . ServicioOcrVision::MAXIMO_PAGINAS_PDF . ' páginas: solo se leyeron las primeras.');
            }

            $texto = $lectura['text'];
        }

        $inicio = hrtime(true);
        $resultado = $interprete->interpretar((string) $texto);
        $this->line(sprintf('Tiempo de la interpretación con Claude: %.2f s', (hrtime(true) - $inicio) / 1_000_000_000));
        $this->newLine();

        $productos = Producto::query()->whereIn('id', array_column($resultado['coincidencias'], 'producto_id'))->get()->keyBy('id');

        $this->info('Productos identificados (' . count($resultado['coincidencias']) . ')');
        $this->table(
            ['SKU', 'Producto', 'Cantidad', 'Texto original'],
            array_map(fn (array $linea) => [
                $productos[$linea['producto_id']]->sku ?? '?',
                $productos[$linea['producto_id']]->nombre ?? '?',
                $linea['cantidad'],
                $linea['texto_original'],
            ], $resultado['coincidencias'])
        );

        if ($resultado['sin_coincidencia'] !== []) {
            $this->warn('Líneas sin asociar (' . count($resultado['sin_coincidencia']) . ')');
            $this->table(
                ['Texto', 'Cantidad leída'],
                array_map(fn (array $linea) => [$linea['text'], $linea['cantidad'] ?? '—'], $resultado['sin_coincidencia'])
            );
        }

        $this->line('No se guardó nada. Agrega --cliente=ID para crear el pedido pendiente de revisión.');

        return self::SUCCESS;
    }

    private function crearPedido(ServicioCapturaPedido $captura, Cliente $cliente, ?string $bytes, ?string $mime, ?string $texto): int
    {
        $pedido = $bytes !== null
            ? $captura->desdeArchivo($cliente, $bytes, (string) $mime)
            : $captura->desdeTexto($cliente, (string) $texto);

        $pedido->load('detalles.producto');

        $this->info("Pedido {$pedido->codigo} creado para {$cliente->razon_social} (pendiente de revisión).");

        foreach ($pedido->detalles as $linea) {
            $this->line(sprintf('  %s × %d', $linea->producto->sku ?? '?', $linea->cantidad_solicitada));
        }

        foreach ((array) $pedido->lineas_sin_coincidencia as $linea) {
            $this->warn('  Sin asociar: ' . ($linea['text'] ?? ''));
        }

        if ($pedido->duracion_ocr_ms !== null) {
            $this->line(sprintf('Lectura de la IA: %.2f s', $pedido->duracion_ocr_ms / 1000));
        }

        $this->line($pedido->requiere_revision_manual ? 'Marcado: revisar con atención.' : 'Sin observaciones de la IA.');
        $this->line('Ábrelo en: ' . route('pedidos.show', $pedido));

        return self::SUCCESS;
    }
}