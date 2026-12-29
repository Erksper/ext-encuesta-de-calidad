define('encuesta-calidad-servicio:views/landing', ['view'], function (View) {

    return View.extend({

        template: 'encuesta-calidad-servicio:landing',

        events: {
            'click [data-action="ir"]': function (e) {
                this.getRouter().navigate('#CalidadServicio/' + $(e.currentTarget).data('ruta'), {trigger: true});
            }
        },

        setup: function () {
            this.wait(
                Espo.Ajax.getRequest('CalidadServicio/action/estado').then(function (resp) {
                    this.estado = resp;
                }.bind(this))
            );
        },

        data: function () {
            var e = this.estado || {};
            var p = e.periodo;

            return {
                esCasaNacional: e.esCasaNacional,
                esAdmin: e.esAdmin,
                hayPeriodo: !!p,
                activo: p && p.activo,
                puedeContestar: e.puedeContestar && p && p.activo && !e.yaContesto,
                yaContesto: e.puedeContestar && e.yaContesto,
                inicio: p && this.getDateTime().toDisplayDate(p.fechaInicio),
                fin: p && this.getDateTime().toDisplayDate(p.fechaFin)
            };
        }
    });
});
