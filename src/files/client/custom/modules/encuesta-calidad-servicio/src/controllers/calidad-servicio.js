define('encuesta-calidad-servicio:controllers/calidad-servicio', ['controllers/base'], function (Dep) {

    return Dep.extend({

        defaultAction: 'index',

        actionIndex: function () {
            this.main('encuesta-calidad-servicio:views/landing', {scope: 'CalidadServicio'});
        },

        actionPeriodo: function () {
            this.main('encuesta-calidad-servicio:views/periodo', {scope: 'CalidadServicio'});
        },

        actionEncuesta: function () {
            this.main('encuesta-calidad-servicio:views/responder', {scope: 'CalidadServicio'});
        },

        actionPendientes: function () {
            this.main('encuesta-calidad-servicio:views/pendientes', {scope: 'CalidadServicio'});
        },

        actionReportes: function () {
            this.main('encuesta-calidad-servicio:views/reportes', {scope: 'CalidadServicio'});
        },

        actionAjustes: function () {
            this.main('encuesta-calidad-servicio:views/ajustes', {scope: 'CalidadServicio'});
        },
    });
});
