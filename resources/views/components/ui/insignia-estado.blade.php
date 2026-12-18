@props(['activo' => true, 'activoEtiqueta' => 'Activo', 'inactivoEtiqueta' => 'Inactivo'])

<span @class([
    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
    'bg-forest-50 text-forest' => $activo,
    'bg-gray-100 text-muted' => ! $activo,
])>
    <span @class(['h-1.5 w-1.5 rounded-full', 'bg-forest' => $activo, 'bg-muted' => ! $activo])></span>
    {{ $activo ? $activoEtiqueta : $inactivoEtiqueta }}
</span>