define('encuesta-calidad-servicio:views/reportes', ['view'], function (View) {

    var esc = function (t) { return Handlebars.Utils.escapeExpression(t === null || t === undefined ? '' : t); };

    var negritas = function (t) {
        return esc(t).replace(/\*\*([\s\S]+?)\*\*/g, '<strong>$1</strong>');
    };

    // Tamaño de cada página de comentarios, en caracteres. Ajustar a prueba y error.
    var CAPACIDAD = 1800;
    var MINIMO_POR_COMENTARIO = 150;

    var paginar = function (comentarios) {
        var paginas = [];
        var usado = 0;

        comentarios.forEach(function (texto) {
            var peso = Math.max(texto.length, MINIMO_POR_COMENTARIO);

            if (!paginas.length || usado + peso > CAPACIDAD) {
                paginas.push([]);
                usado = 0;
            }

            paginas[paginas.length - 1].push(texto);
            usado += peso;
        });

        return paginas;
    };

    return View.extend({

        template: 'encuesta-calidad-servicio:reportes',

        events: {
            'change #encase-periodo-reporte': function (e) {
                this.cargar(e.currentTarget.value);
            },
            'click [data-tab]': function (e) {
                var tab = $(e.currentTarget).data('tab');
                this.$el.find('[data-tab]').removeClass('active');
                $(e.currentTarget).addClass('active');
                this.$el.find('[data-panel]').hide().filter('[data-panel="' + tab + '"]').show();
            },
            'click [data-pagina]': function (e) {
                var $panel = $(e.currentTarget).closest('[data-panel]');
                var $paginas = $panel.find('.encase-comentarios');
                var actual = $paginas.index($paginas.filter(':visible'));
                var nueva = actual + Number($(e.currentTarget).data('pagina'));

                if (nueva >= 0 && nueva < $paginas.length) {
                    $paginas.hide().eq(nueva).show();
                }
            },
            'click [data-action="pdf"]': 'imprimir'
        },

        afterRender: function () {
            this.cargar();
        },

        cargar: function (periodoId) {
            var datos = periodoId ? {periodoId: periodoId} : {};

            Espo.Ajax.getRequest('CalidadServicioReportes/action/datos', datos).then(this.pintar.bind(this));
        },

        pintar: function (r) {
            var fecha = function (f) { return this.getDateTime().toDisplayDate(f); }.bind(this);
            var actual = r.periodos.filter(function (p) { return p.id === r.periodoId; })[0];
            var anio = actual ? actual.inicio.slice(0, 4) : '';

            var selector = r.periodos.map(function (p) {
                return '<option value="' + esc(p.id) + '"' + (p.id === r.periodoId ? ' selected' : '') + '>' +
                    esc(fecha(p.inicio) + ' al ' + fecha(p.fin)) + '</option>';
            }).join('');

            var tabs = '<button class="encase-tab-btn active" data-tab="portada">Portada</button>';
            var paneles = '<div data-panel="portada"><div class="encase-hoja encase-portada">' +
                '<h1>Resultados Encuesta Calidad de Servicio<br>Año ' + esc(anio) + '</h1>' +
                '<p><span class="encase-resaltado">CENTURY 21 VENEZUELA</span></p>' +
                '<p>Informe Integral de Gestión<br>Indicadores y Comentarios de la Red</p>' +
                '<p><strong>' + r.total + '</strong> encuesta(s) respondida(s)</p></div></div>';

            r.categorias.forEach(function (c, i) {
                tabs += '<button class="encase-tab-btn" data-tab="c' + i + '">' + esc(c.name) + '</button>';
                paneles += '<div data-panel="c' + i + '" style="display:none;">' + this.hojaMetricas(c) +
                    this.hojasComentarios(c) + '</div>';
            }.bind(this));

            var rec = r.recomendacion;

            if (rec) {
                tabs += '<button class="encase-tab-btn" data-tab="rec">Recomendación</button>';
                paneles += '<div data-panel="rec" style="display:none;"><div class="encase-hoja encase-recomendacion">' +
                    '<h2>Recomendación</h2><p>' + negritas(rec.texto) + '</p><strong>' + esc(rec.porcentaje) + '%</strong>' +
                    '<p>Probabilidad de recomendación</p></div>' +
                    this.hojasComentarios({name: 'Recomendación', comentarios: rec.comentarios}) + '</div>';
            }

            this.$el.find('#encase-reporte').html(
                '<div class="encase-barra"><select id="encase-periodo-reporte" class="form-control">' + selector + '</select>' +
                '<button class="encase-btn" data-action="pdf"><i class="fas fa-file-pdf"></i> Descargar PDF</button>' +
                '<a href="#CalidadServicio" class="btn btn-default">Volver</a></div>' +
                (r.total ? '<div class="encase-tabs-nav">' + tabs + '</div>' + paneles :
                    '<p class="text-center">No hay encuestas respondidas en este periodo.</p>')
            );
        },

        hojaMetricas: function (c) {
            var base = c.preguntas.length ? c.preguntas[0].opciones : [];
            var leyenda = base.map(function (o, i) {
                return '<b>' + (i + 1) + '</b> ' + esc(o);
            }).join(' &nbsp;|&nbsp; ');

            var filas = c.preguntas.map(function (p) {
                return '<div class="encase-metrica"><div class="encase-metrica-texto">' + negritas(p.texto) + '</div>' +
                    '<div class="encase-barra-fondo"><div class="encase-barra-valor" style="width:' + (p.promedio * 20) + '%;">' +
                    Number(p.promedio).toFixed(2) + '</div></div></div>';
            }).join('');

            return '<div class="encase-hoja"><h2 class="encase-titulo-promedio"><span>' + esc(c.name) + '</span>' +
                (c.preguntas.length ? '<span>' + esc(c.promedio) + '%</span>' : '') + '</h2><div class="encase-leyenda">' + leyenda + '</div>' +
                filas + '</div>';
        },

        hojasComentarios: function (c) {
            var paginas = paginar(c.comentarios);

            if (!paginas.length) {
                return '';
            }

            var hojas = paginas.map(function (pagina, i) {
                return '<div class="encase-hoja encase-comentarios"' + (i ? ' style="display:none;"' : '') + '>' +
                    '<h2>' + esc(c.name) + ': Comentarios</h2><div class="encase-comentarios-grid">' +
                    pagina.map(function (t) {
                        return '<div class="encase-comentario' + (t.length > 500 ? ' largo' : '') + '">' + esc(t) + '</div>';
                    }).join('') +
                    '</div><div class="encase-pagina">Página ' + (i + 1) + ' de ' + paginas.length + '</div></div>';
            }).join('');

            var nav = paginas.length > 1 ?
                '<div class="encase-barra"><button class="btn btn-default" data-pagina="-1">Anterior</button>' +
                '<button class="btn btn-default" data-pagina="1">Siguiente</button></div>' : '';

            return hojas + nav;
        },

        imprimir: function () {
            var periodoId = this.$el.find('#encase-periodo-reporte').val();

            window.open('api/v1/CalidadServicioReportes/action/pdf?periodoId=' + encodeURIComponent(periodoId), '_blank');
            Espo.Ui.success('Generando PDF...');
        }
    });
});
