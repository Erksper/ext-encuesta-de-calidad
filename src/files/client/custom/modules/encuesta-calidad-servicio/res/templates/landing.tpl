<link rel="stylesheet" type="text/css" href="client/custom/modules/encuesta-calidad-servicio/res/css/encase-landing.css">
<div class="encase-page-header notranslate" translate="no">
    <div class="encase-header-icon"><i class="fas fa-star"></i></div>
    <div>
        <h2 class="encase-page-title">Encuesta de Calidad de Servicio</h2>
        <p class="encase-page-sub">Evaluación del servicio de Casa Nacional</p>
    </div>
</div>
<div class="record-container notranslate" translate="no">
<div class="row"><div class="col-md-8 col-md-offset-2">
{{#if activo}}
<div class="encase-periodo-band">
    <i class="fas fa-calendar-check"></i> Periodo activo: <strong>{{inicio}}</strong> al <strong>{{fin}}</strong>
    <p class="encase-anonimato-texto">
        <i class="fas fa-user-secret"></i>
        <span class="encase-resaltado">Responde la encuesta de manera totalmente anónima, ten la confianza de que nadie podrá saber qué respondiste.</span>
        Este módulo se hizo especialmente pensando en el anonimato y no relaciona tus respuestas con tu usuario.
    </p>
</div>
{{/if}}
<div class="encase-main-card"><div class="encase-main-card-body">
{{#if esCasaNacional}}
<button class="encase-btn" data-action="ir" data-ruta="periodo"><i class="fas fa-calendar-alt"></i> {{#if hayPeriodo}}Editar Periodo{{else}}Crear Periodo{{/if}}</button>
<button class="encase-btn" data-action="ir" data-ruta="pendientes"><i class="fas fa-users-cog"></i> Ver Pendientes</button>
<button class="encase-btn" data-action="ir" data-ruta="reportes"><i class="fas fa-chart-bar"></i> Reportes</button>
{{/if}}
{{#if yaContesto}}
<p class="text-center"><i class="fas fa-check-circle"></i> Ya contestaste la encuesta de este periodo. ¡Gracias!</p>
{{/if}}
{{#if puedeContestar}}
<button class="encase-btn" data-action="ir" data-ruta="encuesta"><i class="fas fa-clipboard-list"></i> Contestar Encuesta</button>
{{/if}}
{{#if esAdmin}}
<button class="encase-btn" data-action="ir" data-ruta="ajustes"><i class="fas fa-cog"></i> Ajustes</button>
{{/if}}
</div></div>
</div></div>
</div>
