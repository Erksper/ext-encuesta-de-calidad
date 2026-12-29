define('encuesta-calidad-servicio:views/ajustes', ['view'], function (View) {

    return View.extend({

        template: 'encuesta-calidad-servicio:ajustes',

        events: {
            'click [data-action="crearPreguntas"]': 'crearPreguntas',
            'click [data-action="guardarAjustes"]': 'guardarAjustes'
        },

        setup: function () {
            if (!this.getUser().isAdmin()) {
                this.getRouter().navigate('#CalidadServicio', {trigger: true});
                return;
            }

            this.wait(
                Espo.Ajax.getRequest('CalidadServicioAjustes/action/datos').then(function (resp) {
                    this.ajustes = resp;
                }.bind(this))
            );
        },

        data: function () {
            var a = this.ajustes || {};

            return {
                modoPrueba: a.modoPrueba,
                esperaGeneral: a.esperaGeneral,
                esperaIndividual: a.esperaIndividual,
                telefonos: (a.telefonos || []).join('\n')
            };
        },

        crearPreguntas: function () {
            var mensaje = 'Se crearán las preguntas que falten y se desactivarán las que no estén en la lista. ' +
                'Evita hacerlo con un periodo en curso. ¿Continuar?';

            this.confirm(mensaje, function () {
                Espo.Ajax.postRequest('CalidadServicioAjustes/action/crearPreguntas').then(function (resp) {
                    Espo.Ui.success('Creadas: ' + resp.creadas + '. Desactivadas: ' + resp.desactivadas + '.');
                });
            });
        },

        guardarAjustes: function () {
            Espo.Ajax.postRequest('CalidadServicioAjustes/action/guardar', {
                modoPrueba: this.$el.find('#encase-modo-prueba').is(':checked'),
                telefonos: this.$el.find('#encase-telefonos').val().split('\n'),
                esperaGeneral: this.$el.find('#encase-espera-general').val(),
                esperaIndividual: this.$el.find('#encase-espera-individual').val()
            }).then(function () {
                Espo.Ui.success('Ajustes guardados.');
            }.bind(this));
        }
    });
});
