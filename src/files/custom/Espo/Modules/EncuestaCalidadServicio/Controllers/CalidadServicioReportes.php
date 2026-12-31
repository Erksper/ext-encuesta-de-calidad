<?php

namespace Espo\Modules\EncuestaCalidadServicio\Controllers;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Modules\EncuestaCalidadServicio\Classes\ReportePdf;
use Espo\Core\Exceptions\Forbidden;
use Espo\Entities\User;
use Espo\ORM\EntityManager;

class CalidadServicioReportes
{
    public function __construct(private EntityManager $entityManager, private User $user)
    {
        $filas = $this->consultar(
            "SELECT 1 FROM role_user ru
             INNER JOIN role r ON r.id = ru.role_id AND r.deleted = 0
             WHERE ru.user_id = ? AND ru.deleted = 0 AND LOWER(r.name) = 'casa nacional'",
            [$user->getId()]
        );

        if (!$user->isAdmin() && !$filas) {
            throw new Forbidden('No tiene permisos para ver los reportes.');
        }
    }

    public function getActionDatos(Request $request): array
    {
        $periodos = $this->consultar(
            "SELECT id, fecha_inicio AS inicio, fecha_fin AS fin FROM encase_periodo
             WHERE deleted = 0 ORDER BY fecha_inicio DESC"
        );
        $periodoId = $request->getQueryParam('periodoId') ?: ($periodos[0]['id'] ?? '');

        $total = $this->consultar(
            "SELECT COUNT(*) AS n FROM encase_encuesta WHERE periodo_id = ? AND deleted = 0",
            [$periodoId]
        )[0]['n'];

        $filas = $this->consultar(
            "SELECT c.id AS categoriaId, c.name AS categoria, p.id AS preguntaId, p.pregunta, p.tipo,
                    p.opciones, r.seleccion, r.texto
             FROM encase_respuesta r
             INNER JOIN encase_encuesta e ON e.id = r.encuesta_id AND e.deleted = 0
             INNER JOIN encase_pregunta p ON p.id = r.pregunta_id
             INNER JOIN encase_categoria c ON c.id = p.categoria_id
             WHERE r.deleted = 0 AND e.periodo_id = ?
             ORDER BY c.orden, p.orden",
            [$periodoId]
        );

        $categorias = [];

        foreach ($filas as $f) {
            $id = $f['categoriaId'];
            $categorias[$id] ??= ['name' => $f['categoria'], 'preguntas' => [], 'comentarios' => []];

            if ($f['tipo'] === 'texto') {
                $categorias[$id]['comentarios'][] = $f['texto'];
                continue;
            }

            $categorias[$id]['preguntas'][$f['preguntaId']] ??= [
                'texto' => $f['pregunta'],
                'opciones' => json_decode($f['opciones'] ?? '[]', true) ?: [],
                'valores' => [],
            ];
            $categorias[$id]['preguntas'][$f['preguntaId']]['valores'][] = (int) $f['seleccion'];
        }

        foreach ($categorias as &$categoria) {
            // Orden aleatorio: evita relacionar comentarios de una misma persona.
            shuffle($categoria['comentarios']);

            $categoria['preguntas'] = array_map(fn ($p) => [
                'texto' => $p['texto'],
                'opciones' => $p['opciones'],
                'promedio' => round(array_sum($p['valores']) / count($p['valores']), 2),
            ], array_values($categoria['preguntas']));
        }
        unset($categoria);

        // La pregunta de recomendación va aparte, con los comentarios de su categoría (Eventos).
        $recomendacion = null;

        foreach ($categorias as &$categoria) {
            foreach ($categoria['preguntas'] as $i => $p) {
                if (($p['opciones'][0] ?? '') !== 'Nada probable') {
                    continue;
                }

                $recomendacion = [
                    'texto' => $p['texto'],
                    'porcentaje' => round($p['promedio'] * 20, 1),
                    'comentarios' => $categoria['comentarios'],
                ];
                array_splice($categoria['preguntas'], $i, 1);
                $categoria['comentarios'] = [];
                break;
            }
        }
        unset($categoria);

        foreach ($categorias as &$categoria) {
            $promedios = array_column($categoria['preguntas'], 'promedio');
            $categoria['promedio'] = $promedios ? round(array_sum($promedios) / count($promedios) * 20, 1) : null;
        }
        unset($categoria);

        return [
            'periodos' => $periodos,
            'periodoId' => $periodoId,
            'total' => (int) $total,
            'recomendacion' => $recomendacion,
            'categorias' => array_values($categorias),
        ];
    }

    public function getActionPdf(Request $request): void
    {
        $datos = $this->getActionDatos($request);
        $periodo = array_column($datos['periodos'], null, 'id')[$datos['periodoId']] ?? null;

        if (!$periodo || !$datos['total']) {
            throw new BadRequest('No hay encuestas respondidas en este periodo.');
        }

        set_time_limit(0);

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml(ReportePdf::html($datos, substr($periodo['inicio'], 0, 4)));
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream('Calidad_de_Servicio_' . $periodo['inicio'] . '.pdf', ['Attachment' => true]);
        exit;
    }

    private function consultar(string $sql, array $params = []): array
    {
        $sth = $this->entityManager->getPDO()->prepare($sql);
        $sth->execute($params);

        return $sth->fetchAll(\PDO::FETCH_ASSOC);
    }
}
