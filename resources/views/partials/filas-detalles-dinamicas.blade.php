<script>
    (function () {
        var filas = document.getElementById('item-rows');
        var plantilla = document.getElementById('item-row-template');
        var botonAgregar = document.getElementById('add-row');
        var elementoTotal = document.getElementById('total-units');

        if (!filas || !plantilla || !botonAgregar) { return; }

        var siguiente = parseInt(filas.dataset.next, 10);

        function comprobarExistencias(fila) {
            var selector = fila.querySelector('select');
            var entrada = fila.querySelector('input[type="number"]');
            var advertencia = fila.querySelector('[data-stock-warning]');
            if (!selector || !entrada || !advertencia) { return; }

            var opcion = selector.options[selector.selectedIndex];
            var disponible = opcion && opcion.dataset.available !== undefined
                ? parseInt(opcion.dataset.available, 10)
                : NaN;
            var cantidad = parseInt(entrada.value, 10);

            if (!isNaN(disponible) && !isNaN(cantidad) && cantidad > disponible) {
                advertencia.textContent = 'Supera el stock disponible (' + disponible.toLocaleString('es-PE') + ').';
                advertencia.classList.remove('hidden');
            } else {
                advertencia.classList.add('hidden');
            }
        }

        function actualizar() {
            var total = 0;
            filas.querySelectorAll('input[type="number"]').forEach(function (entrada) {
                var valor = parseInt(entrada.value, 10);
                if (!isNaN(valor) && valor > 0) { total += valor; }
            });

            if (elementoTotal) { elementoTotal.textContent = total.toLocaleString('es-PE'); }

            var unicaFila = filas.querySelectorAll('[data-row]').length === 1;
            filas.querySelectorAll('[data-remove]').forEach(function (boton) { boton.disabled = unicaFila; });
            filas.querySelectorAll('[data-row]').forEach(comprobarExistencias);
        }

        botonAgregar.addEventListener('click', function () {
            var contenedor = document.createElement('div');
            contenedor.innerHTML = plantilla.innerHTML.split('__INDEX__').join(siguiente++).trim();
            filas.appendChild(contenedor.firstElementChild);
            actualizar();
        });

        filas.addEventListener('click', function (evento) {
            var boton = evento.target.closest('[data-remove]');
            if (!boton || filas.querySelectorAll('[data-row]').length === 1) { return; }
            boton.closest('[data-row]').remove();
            actualizar();
        });

        filas.addEventListener('input', actualizar);
        filas.addEventListener('change', actualizar);
        actualizar();
    })();
</script>