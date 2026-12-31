define('encuesta-calidad-servicio:views/responder', ['view'], function (View) {

    var botonTab = function (tab, texto) {
        return '<button type="button" class="encase-btn" style="width:auto; padding:10px 22px;" data-next-tab="' + tab + '">' + texto + '</button>';
    };

    return View.extend({

        template: 'encuesta-calidad-servicio:responder',

        events: {
            'click .encase-tab-btn': function (e) {
                this._activarTab($(e.currentTarget).data('tab'));
            },
            'click [data-next-tab]': function (e) {
                this._activarTab($(e.currentTarget).data('next-tab'));
                window.scrollTo({top: 0, behavior: 'smooth'});
            },
            'click .encase-opcion-btn': function (e) {
                var $btn = $(e.currentTarget);
                $btn.siblings().removeClass('selected');
                $btn.addClass('selected');
                this._cambio($btn);
            },
            'input .encase-pregunta-textarea': function (e) {
                this._cambio($(e.currentTarget));
            },
            'click [data-action="enviar"]': 'enviar'
        },

        setup: function () {
            this.categorias = [];
            this.once('remove', function () { this._avisoSalida(false); }.bind(this));
        },

        afterRender: function () {
            this.$tabsNav = this.$el.find('#encase-tabs-nav');
            this.$tabsContent = this.$el.find('#encase-tabs-content');

            Espo.Ajax.getRequest('CalidadServicioEncuesta/action/datos').then(function (resp) {
                this.categorias = resp.categorias;
                this._renderTabs();
            }.bind(this)).catch(function () {
                this.getRouter().navigate('#CalidadServicio', {trigger: true});
            }.bind(this));
        },

        _cambio: function ($el) {
            this._avisoSalida(true);
            this._actualizarIndicadorTab($el.closest('.encase-tab-pane').attr('id'));
        },

        // Sin guardado parcial: avisa antes de salir y perder lo marcado.
        _avisoSalida: function (activar) {
            var router = this.getRouter();

            if (router.addWindowLeaveOutObject) {
                router[activar ? 'addWindowLeaveOutObject' : 'removeWindowLeaveOutObject'](this);
            } else {
                router.confirmLeaveOut = activar;
            }
        },

        _renderTabs: function () {
            if (!this.categorias.length) {
                this.$tabsContent.html('<p style="text-align:center; padding:30px; color:#666;">' +
                    'No hay categorías de preguntas configuradas.</p>');
                return;
            }

            var navHtml = '';
            var panesHtml = '';

            this.categorias.forEach(function (cat, index) {
                var tabId = 'encase-tab-' + cat.id;
                var activa = index === 0;

                navHtml += '<button class="encase-tab-btn' + (activa ? ' active' : '') + '" data-tab="' + tabId + '">' +
                    '<span class="encase-tab-check"><i class="fas fa-check"></i></span>' +
                    Handlebars.Utils.escapeExpression(cat.name) +
                    '</button>';

                var preguntasHtml = (cat.preguntas || []).map(function (p) {
                    return this._renderPregunta(p);
                }.bind(this)).join('');

                var anterior = index ? 'encase-tab-' + this.categorias[index - 1].id : null;
                var siguienteCat = this.categorias[index + 1];
                var siguienteHtml = '<div class="encase-siguiente-tab-wrap" style="display:flex; justify-content:space-between;">' +
                    (anterior ? botonTab(anterior, '<i class="fas fa-arrow-left"></i> Categoría anterior') : '<span></span>') +
                    (siguienteCat ? botonTab('encase-tab-' + siguienteCat.id, 'Siguiente categoría <i class="fas fa-arrow-right"></i>') : '') +
                    '</div>';

                panesHtml += '<div class="encase-tab-pane' + (activa ? ' active' : '') + '" id="' + tabId + '">' +
                    '<p class="encase-descripcion"><span class="encase-resaltado">' + Handlebars.Utils.escapeExpression(cat.informacion || '') + '</span></p>' +
                    preguntasHtml +
                    (this.categorias[index + 1] ? '' : '<p class="text-center"><strong>GRACIAS POR SU TIEMPO Y SU PARTICIPACIÓN.</strong></p>') +
                    siguienteHtml +
                    '</div>';
            }.bind(this));

            this.$tabsNav.html(navHtml);
            this.$tabsContent.html(panesHtml);
            this.tabActual = 'encase-tab-' + this.categorias[0].id;

            this.categorias.forEach(function (cat) {
                this._actualizarIndicadorTab('encase-tab-' + cat.id);
            }.bind(this));
        },

        _renderPregunta: function (p) {
            var body = '';

            if (p.tipo === 'seleccion_simple') {
                var opciones = (p.opciones || []).map(function (texto, i) {
                    return '<button type="button" class="encase-opcion-btn" data-valor="' + (i + 1) + '">' +
                        '<span>' + Handlebars.Utils.escapeExpression(texto) + '</span></button>';
                }).join('');

                body = '<div class="encase-opciones-seleccion" data-pregunta-id="' + p.id + '" data-tipo="seleccion_simple" data-obligatoria="1">' +
                    opciones + '</div>';
            } else {
                body = '<textarea class="encase-pregunta-textarea" data-pregunta-id="' + p.id + '" data-tipo="texto" data-obligatoria="' + (p.obligatoria ? 1 : 0) + '"' +
                    '></textarea>';
            }

            return '<div class="encase-pregunta-block">' +
                '<div class="encase-pregunta-texto">' + Handlebars.Utils.escapeExpression(p.texto).replace(/\*\*([\s\S]+?)\*\*/g, '<strong>$1</strong>') +
                (p.obligatoria ? '' : ' <small>(opcional)</small>') + '</div>' +
                body +
                '</div>';
        },

        _activarTab: function (tabId) {
            this.tabActual = tabId;
            this.$tabsNav.find('.encase-tab-btn').removeClass('active');
            this.$tabsNav.find('.encase-tab-btn[data-tab="' + tabId + '"]').addClass('active');
            this.$tabsContent.find('.encase-tab-pane').removeClass('active');
            this.$tabsContent.find('#' + tabId).addClass('active');
        },

        _actualizarIndicadorTab: function (tabId) {
            if (!tabId) return;
            var $pane = this.$tabsContent.find('#' + tabId);
            var completa = true;

            $pane.find('[data-obligatoria="1"]').each(function (i, el) {
                var $el = $(el);
                if ($el.data('tipo') === 'seleccion_simple') {
                    if (!$el.find('.encase-opcion-btn.selected').length) completa = false;
                } else {
                    if (!$.trim($el.val() || '').length) completa = false;
                }
            });

            this.$tabsNav.find('.encase-tab-btn[data-tab="' + tabId + '"]')
                .toggleClass('encase-tab-completa', completa);
        },

        _recolectarRespuestas: function () {
            var respuestas = [];

            this.$tabsContent.find('[data-pregunta-id]').each(function (i, el) {
                var $el = $(el);
                var preguntaId = $el.data('pregunta-id');
                var tipo = $el.data('tipo');

                if (tipo === 'seleccion_simple') {
                    var $sel = $el.find('.encase-opcion-btn.selected');
                    respuestas.push({
                        preguntaId: preguntaId,
                        seleccion: $sel.length ? $sel.data('valor').toString() : null,
                        texto: null
                    });
                } else {
                    respuestas.push({
                        preguntaId: preguntaId,
                        seleccion: null,
                        texto: $el.val() || ''
                    });
                }
            });

            return respuestas;
        },

        enviar: function () {
            var respuestas = this._recolectarRespuestas();
            var incompleta = !respuestas.length || this.$tabsContent.find('[data-obligatoria="1"]').toArray().some(function (el) {
                var $el = $(el);

                return $el.data('tipo') === 'texto' ? !$.trim($el.val()) : !$el.find('.selected').length;
            });

            if (incompleta) {
                Espo.Ui.error('Responde todas las preguntas obligatorias antes de enviar.');
                return;
            }

            this.confirm('Una vez enviada no podrás modificarla. ¿Enviar encuesta?', function () {
                var $boton = this.$el.find('[data-action="enviar"]').prop('disabled', true);

                Espo.Ajax.postRequest('CalidadServicioEncuesta/action/enviar', {
                    respuestas: respuestas
                }).then(function () {
                    this._avisoSalida(false);
                    Espo.Ui.success('¡Encuesta enviada! Gracias por tu evaluación.');
                    this.getRouter().navigate('#CalidadServicio', {trigger: true});
                }.bind(this)).catch(function () {
                    $boton.prop('disabled', false);
                });
            }.bind(this));
        }
    });
});
