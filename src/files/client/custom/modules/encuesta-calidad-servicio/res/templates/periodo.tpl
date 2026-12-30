<link rel="stylesheet" type="text/css" href="client/custom/modules/encuesta-calidad-servicio/res/css/encase-landing.css">
<link rel="stylesheet" type="text/css" href="client/custom/modules/encuesta-calidad-servicio/res/css/encase-periodo.css">
<div class="encase-page-header notranslate" translate="no">
    <div class="encase-header-icon"><i class="fas fa-calendar-alt"></i></div>
    <div>
        <h2 class="encase-page-title">Periodo</h2>
        <p class="encase-page-sub">Define las fechas de la encuesta</p>
    </div>
</div>
<div class="record-container notranslate" translate="no">
<div class="row"><div class="col-md-8 col-md-offset-2">
<div class="encase-main-card"><div class="encase-main-card-body">
<div class="encase-periodo-fechas">
<div class="encase-periodo-fecha-group">
    <label for="encase-fecha-inicio">Fecha de inicio</label>
    <input type="date" id="encase-fecha-inicio" value="{{fechaInicio}}" min="{{minInicio}}" {{#if editando}}disabled{{/if}}>
</div>
<div class="encase-periodo-fecha-group">
    <label for="encase-fecha-fin">Fecha de fin</label>
    <input type="date" id="encase-fecha-fin" value="{{fechaFin}}" min="{{minFin}}">
</div>
</div>
<div class="encase-periodo-acciones">
    <a href="#CalidadServicio" class="encase-btn"><i class="fas fa-arrow-left"></i> Cancelar</a>
    <button class="encase-btn" data-action="guardarPeriodo"><i class="fas fa-save"></i> Guardar Periodo</button>
</div>
</div></div>
</div></div>
</div>
