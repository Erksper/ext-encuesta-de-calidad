<?php

namespace Espo\Modules\EncuestaCalidadServicio\Classes;

// HTML del informe para Dompdf (no admite flex ni grid: se maqueta con tablas).
class ReportePdf
{
    public static function html(array $datos, string $anio): string
    {
        $e = fn ($t) => htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8');

        $negritas = fn ($t) => preg_replace('/\*\*(.+?)\*\*/s', '<b>$1</b>', $e($t));

        $html = '<html><head><meta charset="UTF-8"><style>
            @page { margin: 34px 40px 44px; }
            body { font-family: DejaVu Sans, sans-serif; color: #414042; font-size: 11px; }
            h1 { font-size: 30px; text-transform: uppercase; }
            h2 { font-size: 20px; text-transform: uppercase; border-bottom: 3px solid #ffc72c; padding-bottom: 6px; }
            table { width: 100%; border-collapse: collapse; }
            tr { page-break-inside: avoid; }
            td { vertical-align: top; padding: 5px; }
            .portada { text-align: center; padding-top: 170px; }
            .marca { background: #ffc72c; padding: 3px 10px; font-weight: bold; }
            .fondo { background: #f7f5f1; }
            .barra { background: #ffc72c; height: 18px; }
            .comentario { margin-bottom: 8px; padding: 8px 10px; background: #f7f5f1; border-left: 3px solid #ffc72c;
                font-style: italic; page-break-inside: avoid; }
            .nueva { page-break-before: always; }
            .recomendacion { text-align: center; page-break-inside: avoid; }
            .numero { font-size: 56px; font-weight: bold; color: #a19276; }
        </style></head><body>';

        $html .= '<div class="portada"><h1>Resultados Encuesta Calidad de Servicio<br>Año ' . $e($anio) . '</h1>'
            . '<p><span class="marca">CENTURY 21 VENEZUELA</span></p>'
            . '<p>Informe Integral de Gestión<br>Indicadores y Comentarios de la Red</p>'
            . '<p><b>' . (int) $datos['total'] . '</b> encuesta(s) respondida(s)</p></div>';

        foreach ($datos['categorias'] as $c) {
            $html .= '<div class="nueva"><h2>'
                . ($c['preguntas'] ? '<span style="float:right;">' . $c['promedio'] . '%</span>' : '')
                . $e($c['name']) . '</h2><table>';

            foreach ($c['preguntas'] as $p) {
                $html .= '<tr><td style="width:52%; text-align:right;">' . $negritas($p['texto']) . '</td>'
                    . '<td style="width:40%;"><div class="fondo"><div class="barra" style="width:' . ($p['promedio'] * 20)
                    . '%;"></div></div></td><td style="width:8%;"><b>' . number_format($p['promedio'], 2) . '</b></td></tr>';
            }

            $html .= '</table><p style="text-align:right; color:#a19276;">Promedio de 1 a 5</p>';

            // Los comentarios fluyen: cada página se llena y el que no cabe pasa completo a la siguiente.
            if ($c['comentarios']) {
                $html .= '<h2>' . $e($c['name']) . ': Comentarios</h2>';

                foreach ($c['comentarios'] as $texto) {
                    $html .= '<div class="comentario">' . nl2br($e($texto)) . '</div>';
                }
            }

            $html .= '</div>';
        }

        $rec = $datos['recomendacion'];

        if ($rec) {
            $html .= '<div class="nueva"><h2>Recomendación</h2><div class="recomendacion"><p>' . $negritas($rec['texto'])
                . '</p><div class="numero">' . $rec['porcentaje'] . '%</div><p>Probabilidad de recomendación</p></div>';

            foreach ($rec['comentarios'] as $texto) {
                $html .= '<div class="comentario">' . nl2br($e($texto)) . '</div>';
            }

            $html .= '</div>';
        }

        return $html . '</body></html>';
    }
}
