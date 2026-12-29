define('encuesta-calidad-servicio:views/pendientes', ['view'], function (View) {

    var esc = function (t) { return Handlebars.Utils.escapeExpression(t || ''); };

    return View.extend({

        template: 'encuesta-calidad-servicio:pendientes',

        events: {
            'input #encase-buscador-pendientes': function (e) {
                this._filtrar(e.currentTarget.value);
            },
            'click [data-action="enviarTodos"]': function () {
                this.confirmarEnvio('EnviarTodos', {}, '¿Enviar la invitación a todos los pendientes?');
            },
            'click [data-action="enviarUno"]': function (e) {
                var userId = $(e.currentTarget).data('id');
                this.confirmarEnvio('EnviarUno', {userId: userId}, '¿Enviar recordatorio?');
            }
        },

        afterRender: function () {
            this.cargar();
        },

        cargar: function () {
            Espo.Ajax.getRequest('CalidadServicioPendientes/action/lista').then(function (resp) {
                this._renderTabla(resp);
            }.bind(this));
        },

        _fecha: function (fecha) {
            return fecha ? this.getDateTime().toDisplayDateTime(fecha) : 'Nunca enviado';
        },

        _renderTabla: function (resp) {
            var oficina = null;
            var filas = resp.usuarios.map(function (u) {
                var grupo = '';
                var nombreOficina = u.oficina || 'Sin oficina';

                if (nombreOficina !== oficina) {
                    oficina = nombreOficina;
                    grupo = '<tr class="encase-oficina-group-row"><td colspan="6"><i class="fas fa-building"></i> ' +
                        esc(oficina) + '</td></tr>';
                }

                return grupo + '<tr data-nombre="' + esc((u.nombre + ' ' + nombreOficina).toLowerCase()) + '">' +
                    '<td>' + esc(u.nombre) + '</td><td>' + esc(u.rol) + '</td><td>' + esc(nombreOficina) + '</td>' +
                    '<td>' + esc(u.telefono) + '</td>' +
                    '<td style="text-align:center;"><button class="encase-btn-whatsapp" data-action="enviarUno" data-id="' + esc(u.id) + '"' +
                    (u.telefono || resp.modoPrueba ? '' : ' disabled title="Sin teléfono registrado"') +
                    '><i class="fab fa-whatsapp"></i> Enviar</button></td>' +
                    '<td style="text-align:center;"><span class="encase-fecha-envio">' + this._fecha(u.ultimoEnvio) + '</span></td></tr>';
            }.bind(this)).join('');

            var contenido = !resp.hayPeriodo ? '<p class="text-center">No hay un periodo activo.</p>' :
                '<div class="encase-lideres-toolbar">' +
                '<input type="text" class="encase-lideres-buscador" id="encase-buscador-pendientes" placeholder="Buscar por nombre u oficina...">' +
                '<span class="encase-lideres-contador">' + resp.usuarios.length + ' pendiente(s)</span>' +
                '<div style="display:flex; align-items:center; gap:10px;">' +
                '<button class="encase-btn" style="width:auto; padding:8px 18px;" data-action="enviarTodos"><i class="fab fa-whatsapp"></i> Enviar Mensaje</button>' +
                '<span class="encase-fecha-envio">Último envío: ' + this._fecha(resp.ultimoEnvioGeneral) + '</span></div></div>' +
                '<div class="encase-lideres-tabla-wrap"><table class="encase-lideres-tabla"><thead><tr>' +
                '<th>Nombre</th><th>Rol</th><th>Oficina</th><th>Teléfono</th><th>Mensaje</th><th>Último envío</th>' +
                '</tr></thead><tbody id="encase-pendientes-tbody">' + filas + '</tbody></table></div>';

            this.$el.find('#encase-pendientes-body').html(
                '<div class="record-container"><div class="row"><div class="col-md-10 col-md-offset-1">' +
                (resp.modoPrueba ? '<p class="alert alert-warning">Modo de prueba activo: los mensajes van solo a los teléfonos de Ajustes.</p>' : '') +
                '<div class="encase-main-card"><div class="encase-main-card-body">' + contenido + '</div></div>' +
                '<div style="text-align:center; margin-top:16px;"><a href="#CalidadServicio" class="encase-btn" style="width:auto; padding:10px 24px; display:inline-flex;">' +
                '<i class="fas fa-arrow-left"></i> Volver</a></div></div></div></div>'
            );
        },

        _filtrar: function (texto) {
            var t = (texto || '').toLowerCase().trim();
            var $body = this.$el.find('#encase-pendientes-tbody');

            $body.find('tr[data-nombre]').each(function (i, el) {
                $(el).toggle(!t || String($(el).data('nombre')).indexOf(t) !== -1);
            });

            // Oculta las oficinas sin filas visibles.
            $body.find('.encase-oficina-group-row').each(function (i, el) {
                var hay = $(el).nextUntil('.encase-oficina-group-row').filter(function (j, fila) {
                    return fila.style.display !== 'none';
                }).length > 0;
                $(el).toggle(hay);
            });
        },

        confirmarEnvio: function (accion, datos, pregunta) {
            this.confirm(pregunta, function () {
                Espo.Ui.notify('Enviando...');
                Espo.Ajax.postRequest('CalidadServicioPendientes/action/' + accion, datos, {timeout: 0}).then(function (resp) {
                    if (resp.errores.length) {
                        Espo.Ui.error('Enviados: ' + resp.enviados + '. Errores: ' + resp.errores.length + '. ' + resp.errores[0]);
                    } else {
                        Espo.Ui.success('Enviados: ' + resp.enviados);
                    }
                    this.cargar();
                }.bind(this));
            }.bind(this));
        }
    });
});
