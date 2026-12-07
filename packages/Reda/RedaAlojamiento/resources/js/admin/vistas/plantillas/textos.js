/**
 * Inserta al final los datos seleccionados en plantillas de reserva, pago y mediación.
 * Permite mover la caja flotante y arrastrar o eliminar cada ficha en el editor.
 * Los datos se guardan con los marcadores originales para conservar la sustitución existente.
 */
(function ($) {
    'use strict';
    const $vista = $('#plantillas-textos');
    if (!$vista.length) return;

    $(function () {
        const traducciones = window.RedaAlojamientoJson || {};
        const panel = document.querySelector('.reda-variables-flotante');
        const selector = document.getElementById('reda-variable-seleccion');
        let editor;
        const nombres = new Map();
        if (selector) {
            Array.from(selector.options).forEach((opcion) => {
                if (opcion.value) nombres.set(opcion.value, opcion.textContent);
            });
        }

        /** Crea una ficha no editable con un control para retirar el dato del texto. */
        const crearFicha = (documento, marcador) => {
            const ficha = documento.createElement('span');
            ficha.className = 'reda-variable-editor';
            ficha.setAttribute('contenteditable', 'false');
            ficha.dataset.redaVariable = marcador;
            ficha.appendChild(documento.createTextNode(nombres.get(marcador)));
            const quitar = documento.createElement('span');
            quitar.className = 'reda-variable-quitar';
            quitar.setAttribute('role', 'button');
            quitar.setAttribute('tabindex', '0');
            quitar.setAttribute('aria-label', `${traducciones['Eliminar dato'] || 'Eliminar dato'}: ${nombres.get(marcador)}`);
            quitar.textContent = '×';
            ficha.appendChild(quitar);
            return ficha;
        };

        /** Convierte los marcadores existentes en elementos visuales dentro del editor. */
        const mostrarVariables = (html) => {
            const contenedor = document.createElement('div');
            contenedor.innerHTML = html;
            const caminante = document.createTreeWalker(contenedor, NodeFilter.SHOW_TEXT);
            const textos = [];
            while (caminante.nextNode()) textos.push(caminante.currentNode);
            const patron = /\{(?:anfitrion|huesped|alojamiento|llegada|salida|adultos|ninos|total_personas|pais|metodo_pago)\}/g;
            textos.forEach((texto) => {
                if (texto.parentElement.closest('.reda-variable-editor, script, style')) return;
                const fragmento = document.createDocumentFragment();
                let inicio = 0;
                let coincidencia;
                patron.lastIndex = 0;
                while ((coincidencia = patron.exec(texto.nodeValue))) {
                    if (!nombres.has(coincidencia[0])) continue;
                    fragmento.appendChild(document.createTextNode(texto.nodeValue.slice(inicio, coincidencia.index)));
                    fragmento.appendChild(crearFicha(document, coincidencia[0]));
                    inicio = coincidencia.index + coincidencia[0].length;
                }
                if (inicio) {
                    fragmento.appendChild(document.createTextNode(texto.nodeValue.slice(inicio)));
                    texto.replaceWith(fragmento);
                }
            });
            return contenedor.innerHTML;
        };

        /** Restaura los marcadores originales antes de que CKEditor entregue el contenido. */
        const guardarVariables = (html) => {
            const contenedor = document.createElement('div');
            contenedor.innerHTML = html;
            contenedor.querySelectorAll('.reda-variable-editor[data-reda-variable]').forEach((elemento) => {
                const marcador = elemento.getAttribute('data-reda-variable');
                if (nombres.has(marcador)) elemento.replaceWith(document.createTextNode(marcador));
            });
            return contenedor.innerHTML;
        };

        /** Localiza el final del contenido sin añadir la ficha fuera del último bloque. */
        const rangoAlFinal = () => {
            const editable = editor.editable().$;
            const rango = editor.document.$.createRange();
            let nodo = editable;
            let ultimo = nodo.lastChild;
            while (nodo === editable && ultimo && ultimo.nodeType === Node.TEXT_NODE && !ultimo.nodeValue.trim()) {
                ultimo = ultimo.previousSibling;
            }
            while (ultimo && ultimo.nodeType === Node.ELEMENT_NODE
                && !['BR', 'IMG', 'HR', 'INPUT'].includes(ultimo.tagName)
                && ultimo.getAttribute('contenteditable') !== 'false') {
                nodo = ultimo;
                ultimo = nodo.lastChild;
            }
            rango.selectNodeContents(nodo);
            rango.collapse(false);
            if (ultimo && ultimo.nodeType === Node.ELEMENT_NODE && ultimo.tagName === 'BR'
                && (ultimo.hasAttribute('data-cke-bogus') || nodo.childNodes.length === 1)) {
                rango.setStartBefore(ultimo);
                rango.collapse(true);
            }
            return rango;
        };

        /** Localiza un punto de inserción dentro del documento del editor. */
        const rangoEnPunto = (x, y) => {
            const marco = editor.container.$.querySelector('iframe');
            const rectangulo = marco.getBoundingClientRect();
            if (x < rectangulo.left || x > rectangulo.right || y < rectangulo.top || y > rectangulo.bottom) return null;
            const documento = editor.document.$;
            const localX = x - rectangulo.left - marco.clientLeft;
            const localY = y - rectangulo.top - marco.clientTop;
            const objetivo = documento.elementFromPoint(localX, localY);
            if (!objetivo || !editor.editable().$.contains(objetivo)) return null;
            const ficha = objetivo.closest('.reda-variable-editor');
            if (ficha) {
                const rango = documento.createRange();
                const posicion = ficha.getBoundingClientRect();
                if (localX < posicion.left + posicion.width / 2) rango.setStartBefore(ficha);
                else rango.setStartAfter(ficha);
                rango.collapse(true);
                return rango;
            }
            if (documento.caretRangeFromPoint) return documento.caretRangeFromPoint(localX, localY);
            if (documento.caretPositionFromPoint) {
                const posicion = documento.caretPositionFromPoint(localX, localY);
                if (!posicion) return null;
                const rango = documento.createRange();
                rango.setStart(posicion.offsetNode, posicion.offset);
                rango.collapse(true);
                return rango;
            }
            return null;
        };

        /** Inserta o mueve una ficha y conserva la selección y el historial de deshacer. */
        const colocarVariable = (marcador, rango, elementoExistente = null) => {
            const editable = editor.editable().$;
            const documento = editor.document.$;
            if (!rango || !editable.contains(rango.commonAncestorContainer) || !nombres.has(marcador)) return false;
            if (elementoExistente && elementoExistente.contains(rango.commonAncestorContainer)) return false;
            editor.fire('saveSnapshot');
            const elemento = elementoExistente || crearFicha(documento, marcador);
            if (elementoExistente) elemento.remove();
            rango.deleteContents();
            rango.insertNode(elemento);
            rango.setStartAfter(elemento);
            rango.collapse(true);
            editor.focus();
            const seleccion = documento.getSelection();
            seleccion.removeAllRanges();
            seleccion.addRange(rango);
            editor.fire('saveSnapshot');
            editor.fire('change');
            return true;
        };

        /** Retira únicamente la ficha elegida y conserva el historial de deshacer. */
        const quitarVariable = (ficha) => {
            const documento = editor.document.$;
            const rango = documento.createRange();
            rango.setStartBefore(ficha);
            rango.collapse(true);
            editor.fire('saveSnapshot');
            ficha.remove();
            editor.focus();
            const seleccion = documento.getSelection();
            seleccion.removeAllRanges();
            seleccion.addRange(rango);
            editor.fire('saveSnapshot');
            editor.fire('change');
        };

        /** Permite mover una ficha ya insertada con ratón o dedo. */
        const iniciarArrastre = (evento, elementoExistente) => {
            const marcador = elementoExistente.dataset.redaVariable;
            if (!editor || !nombres.has(marcador) || evento.button > 0) return;
            const origen = evento.currentTarget;
            const marco = editor.container.$.querySelector('iframe');
            const desdeEditor = origen.ownerDocument === editor.document.$;
            const coordenadas = (e) => {
                const rectangulo = marco.getBoundingClientRect();
                return { x: e.clientX + (desdeEditor ? rectangulo.left + marco.clientLeft : 0), y: e.clientY + (desdeEditor ? rectangulo.top + marco.clientTop : 0) };
            };
            const inicial = coordenadas(evento);
            let movido = false;
            let fantasma;
            origen.setPointerCapture(evento.pointerId);
            evento.preventDefault();
            const mover = (e) => {
                const punto = coordenadas(e);
                if (!movido && Math.hypot(punto.x - inicial.x, punto.y - inicial.y) > 6) {
                    movido = true;
                    fantasma = document.createElement('span');
                    fantasma.className = 'reda-variable-fantasma';
                    fantasma.textContent = nombres.get(marcador);
                    document.body.appendChild(fantasma);
                }
                if (fantasma) {
                    fantasma.style.left = `${punto.x + 10}px`;
                    fantasma.style.top = `${punto.y + 10}px`;
                }
            };
            const terminar = (e) => {
                origen.removeEventListener('pointermove', mover);
                origen.removeEventListener('pointerup', terminar);
                origen.removeEventListener('pointercancel', cancelar);
                if (fantasma) fantasma.remove();
                if (!movido) return;
                const punto = coordenadas(e);
                const rango = rangoEnPunto(punto.x, punto.y);
                const aviso = document.getElementById('reda-variables-aviso');
                aviso.textContent = colocarVariable(marcador, rango, elementoExistente) ? '' : (traducciones['Suelte el dato dentro del texto.'] || 'Suelte el dato dentro del texto.');
            };
            const cancelar = () => {
                origen.removeEventListener('pointermove', mover);
                origen.removeEventListener('pointerup', terminar);
                origen.removeEventListener('pointercancel', cancelar);
                if (fantasma) fantasma.remove();
            };
            origen.addEventListener('pointermove', mover);
            origen.addEventListener('pointerup', terminar);
            origen.addEventListener('pointercancel', cancelar);
        };

        /** Inicializa el editor y conserva el formato original de almacenamiento. */
        const iniciarEditor = () => {
            if (!window.CKEDITOR) {
                $('<div class="alert alert-warning" role="alert"></div>')
                    .text(traducciones['No se pudo cargar el editor de formato.'] || 'No se pudo cargar el editor de formato.')
                    .prependTo($vista.find('.reda-plantillas-editor .card-body'));
                return;
            }
            editor = window.CKEDITOR.replace('contenido-plantilla', {
                height: 300,
                contentsCss: [window.CKEDITOR.basePath + 'contents.css', $vista.attr('data-estilos-editor')],
                extraAllowedContent: 'span(reda-variable-editor)[contenteditable,data-reda-variable];span(reda-variable-quitar)[role,tabindex,aria-label]',
                toolbar: [
                    ['Bold', 'Italic', 'Underline'],
                    ['BulletedList', 'NumberedList'],
                    ['JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock'],
                    ['Undo', 'Redo']
                ]
            });
            if (!panel) return;
            editor.on('setData', (evento) => { evento.data.dataValue = mostrarVariables(evento.data.dataValue); });
            editor.on('getData', (evento) => { evento.data.dataValue = guardarVariables(evento.data.dataValue); });
            editor.on('instanceReady', () => {
                editor.setData(editor.getData(), () => {
                    selector.disabled = false;
                    editor.editable().$.addEventListener('pointerdown', (evento) => {
                        const quitar = evento.target.closest('.reda-variable-quitar');
                        if (quitar) {
                            evento.preventDefault();
                            evento.stopPropagation();
                            quitarVariable(quitar.closest('.reda-variable-editor'));
                            return;
                        }
                        const ficha = evento.target.closest('.reda-variable-editor');
                        if (ficha) iniciarArrastre(evento, ficha);
                    }, true);
                    editor.editable().$.addEventListener('keydown', (evento) => {
                        const quitar = evento.target.closest('.reda-variable-quitar');
                        if (quitar && (evento.key === 'Enter' || evento.key === ' ')) {
                            evento.preventDefault();
                            evento.stopPropagation();
                            quitarVariable(quitar.closest('.reda-variable-editor'));
                        }
                    }, true);
                });
            });
        };
        iniciarEditor();

        if (panel) {
            const agarradera = panel.querySelector('.reda-variables-agarradera');
            /** Mantiene la ventana accesible dentro de la pantalla visible. */
            const moverPanel = (izquierda, arriba) => {
                panel.style.left = `${Math.max(0, Math.min(izquierda, window.innerWidth - panel.offsetWidth))}px`;
                panel.style.top = `${Math.max(0, Math.min(arriba, window.innerHeight - Math.min(panel.offsetHeight, window.innerHeight)))}px`;
                panel.style.right = 'auto';
                panel.style.bottom = 'auto';
            };
            agarradera.addEventListener('pointerdown', (evento) => {
                if (evento.button > 0) return;
                const rectangulo = panel.getBoundingClientRect();
                const inicialX = evento.clientX;
                const inicialY = evento.clientY;
                agarradera.setPointerCapture(evento.pointerId);
                const mover = (e) => moverPanel(rectangulo.left + e.clientX - inicialX, rectangulo.top + e.clientY - inicialY);
                const terminar = () => {
                    agarradera.removeEventListener('pointermove', mover);
                    agarradera.removeEventListener('pointerup', terminar);
                    agarradera.removeEventListener('pointercancel', terminar);
                };
                agarradera.addEventListener('pointermove', mover);
                agarradera.addEventListener('pointerup', terminar);
                agarradera.addEventListener('pointercancel', terminar);
            });
            agarradera.addEventListener('keydown', (evento) => {
                const desplazamientos = { ArrowLeft: [-20, 0], ArrowRight: [20, 0], ArrowUp: [0, -20], ArrowDown: [0, 20] };
                const desplazamiento = desplazamientos[evento.key];
                if (!desplazamiento) return;
                evento.preventDefault();
                const rectangulo = panel.getBoundingClientRect();
                moverPanel(rectangulo.left + desplazamiento[0], rectangulo.top + desplazamiento[1]);
            });
            window.addEventListener('resize', () => {
                const rectangulo = panel.getBoundingClientRect();
                moverPanel(rectangulo.left, rectangulo.top);
            });
            selector.addEventListener('change', () => {
                const marcador = selector.value;
                if (!nombres.has(marcador)) return;
                selector.value = '';
                const aviso = document.getElementById('reda-variables-aviso');
                aviso.textContent = colocarVariable(marcador, rangoAlFinal()) ? '' : (traducciones['No se pudo insertar el dato en el texto.'] || 'No se pudo insertar el dato en el texto.');
            });
        }

        $vista.on('submit', '.reda-eliminar-plantilla', function () {
            return window.confirm(traducciones['¿Eliminar esta opción de texto?'] || '¿Eliminar esta opción de texto?');
        });
        $vista.on('submit', 'form', function (evento) {
            if (!evento.isDefaultPrevented() && window.RedaNotificaciones) window.RedaNotificaciones.esperar();
        });
        $vista.on('click', '.reda-pagination-container a, .list-group-item, .btn-outline-primary', function (evento) {
            if (!evento.ctrlKey && !evento.metaKey && window.RedaNotificaciones) window.RedaNotificaciones.esperar();
        });
    });
})(jQuery);
