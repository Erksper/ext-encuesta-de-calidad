define('encuesta-calidad-servicio:views/periodo', ['view'], function (View) {

    return View.extend({

        template: 'encuesta-calidad-servicio:periodo',

        events: {
            'click [data-action="guardarPeriodo"]': 'guardarPeriodo'
        },

        setup: function () {
            this.wait(
                Espo.Ajax.getRequest('CalidadServicio/action/estado').then(function (resp) {
                    if (!resp.esCasaNacional) {
                        this.getRouter().navigate('#CalidadServicio', {trigger: true});
                    }
                    this.periodo = resp.periodo;
                }.bind(this))
            );
        },

        data: function () {
            var hoy = this.getDateTime().getToday();
            var p = this.periodo;

            return {
                fechaInicio: p && p.fechaInicio,
                fechaFin: p && p.fechaFin,
                editando: !!p,
                minInicio: p ? '' : hoy,
                minFin: hoy
            };
        },

        guardarPeriodo: function () {
            var inicio = this.$el.find('#encase-fecha-inicio').val();
            var fin = this.$el.find('#encase-fecha-fin').val();

            if (!inicio || !fin || inicio >= fin) {
                Espo.Ui.error('La fecha de inicio debe ser anterior a la fecha de fin.');
                return;
            }

            Espo.Ajax.postRequest('CalidadServicio/action/guardarPeriodo', {
                periodoId: this.periodo ? this.periodo.id : null,
                fechaInicio: inicio,
                fechaFin: fin
            }).then(function () {
                Espo.Ui.success('Periodo guardado correctamente.');
                this.getRouter().navigate('#CalidadServicio', {trigger: true});
            }.bind(this));
        }
    });
});
