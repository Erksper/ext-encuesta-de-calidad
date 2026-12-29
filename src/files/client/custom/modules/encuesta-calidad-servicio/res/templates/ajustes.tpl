<link rel="stylesheet" type="text/css" href="client/custom/modules/encuesta-calidad-servicio/res/css/encase-landing.css">
<div class="encase-page-header notranslate" translate="no">
    <div class="encase-header-icon"><i class="fas fa-cog"></i></div>
    <div>
        <h2 class="encase-page-title">Ajustes</h2>
        <p class="encase-page-sub">Preguntas de la encuesta y pruebas de WhatsApp</p>
    </div>
</div>
<div class="record-container notranslate" translate="no">
<div class="row"><div class="col-md-8 col-md-offset-2">
<div class="encase-main-card"><div class="encase-main-card-body">
    <h4>Preguntas y categorías</h4>
    <button class="btn btn-default" data-action="crearPreguntas"><i class="fas fa-list"></i> Crear preguntas y categorías</button>
</div></div>
<div class="encase-main-card"><div class="encase-main-card-body">
    <h4>WhatsApp</h4>
    <label><input type="checkbox" id="encase-modo-prueba" {{#if modoPrueba}}checked{{/if}}> Enviar solo a los teléfonos de prueba</label>
    <textarea id="encase-telefonos" class="form-control" rows="5" placeholder="Un teléfono por línea, ej. +584121234567">{{telefonos}}</textarea>
    <h4>Tiempos de reenvío (en minutos; 1440 = 24 horas)</h4>
    <label for="encase-espera-general">Envío general</label>
    <input type="number" min="0" step="1" id="encase-espera-general" class="form-control" value="{{esperaGeneral}}">
    <label for="encase-espera-individual">Envío individual</label>
    <input type="number" min="0" step="1" id="encase-espera-individual" class="form-control" value="{{esperaIndividual}}">
    <br>
    <button class="btn btn-primary" data-action="guardarAjustes"><i class="fas fa-save"></i> Guardar</button>
    <a href="#CalidadServicio" class="btn btn-default">Volver</a>
</div></div>
</div></div>
</div>
