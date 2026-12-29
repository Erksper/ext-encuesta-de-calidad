<?php

namespace Espo\Modules\EncuestaCalidadServicio\Controllers;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Utils\Config;
use Espo\Entities\User;
use Espo\ORM\EntityManager;

class CalidadServicioEncuesta
{
    public function __construct(
        private EntityManager $entityManager,
        private User $user,
        private Config $config
    ) {}

    public function getActionDatos(Request $request): array
    {
        $this->periodoParaContestar();
        $categorias = [];

        foreach ($this->preguntas() as $fila) {
            $categorias[$fila['categoriaId']] ??= [
                'id' => $fila['categoriaId'],
                'name' => $fila['categoria'],
                'informacion' => $fila['informacion'],
                'preguntas' => [],
            ];
            $categorias[$fila['categoriaId']]['preguntas'][] = [
                'id' => $fila['id'],
                'texto' => $fila['pregunta'],
                'tipo' => $fila['tipo'],
                'obligatoria' => (bool) $fila['obligatoria'],
                'opciones' => json_decode($fila['opciones'] ?? '[]', true) ?: [],
            ];
        }

        return ['categorias' => array_values($categorias)];
    }

    public function postActionEnviar(Request $request): array
    {
        $periodoId = $this->periodoParaContestar();
        $enviadas = [];

        foreach ((array) ($request->getParsedBody()->respuestas ?? []) as $r) {
            $enviadas[(string) ($r->preguntaId ?? '')] = $r;
        }

        // Todo o nada: cada pregunta activa debe venir respondida.
        $respuestas = [];

        foreach ($this->preguntas() as $p) {
            $r = $enviadas[$p['id']] ?? null;
            $esTexto = $p['tipo'] === 'texto';
            $valor = trim((string) ($esTexto ? ($r->texto ?? '') : ($r->seleccion ?? '')));

            if ($valor === '' && !$p['obligatoria']) {
                continue;
            }

            if ($valor === '' || (!$esTexto && !in_array($valor, ['1', '2', '3', '4', '5'], true))) {
                throw new BadRequest('Debes responder todas las preguntas.');
            }

            $respuestas[] = [
                'preguntaId' => $p['id'],
                ($esTexto ? 'texto' : 'seleccion') => $esTexto ? mb_substr($valor, 0, 5000) : $valor,
            ];
        }

        if (!$respuestas) {
            throw new BadRequest('No hay preguntas configuradas.');
        }

        $this->entityManager->getTransactionManager()->run(function () use ($periodoId, $respuestas) {
            // El índice único (periodo, usuario) impide un doble envío simultáneo.
            $this->entityManager->createEntity('EncaseParticipante', [
                'periodoId' => $periodoId,
                'usuarioId' => $this->user->getId(),
            ]);

            // La encuesta no guarda usuario ni hora.
            $encuesta = $this->entityManager->createEntity('EncaseEncuesta', [
                'name' => 'Encuesta',
                'fecha' => $this->hoy(),
                'periodoId' => $periodoId,
                'claTeamId' => $this->claId(),
            ]);

            foreach ($respuestas as $respuesta) {
                $this->entityManager->createEntity('EncaseRespuesta', $respuesta + [
                    'encuestaId' => $encuesta->getId(),
                ]);
            }
        });

        return ['success' => true];
    }

    /** Valida rol, periodo activo y que no haya contestado. Devuelve el id del periodo. */
    private function periodoParaContestar(): string
    {
        $pdo = $this->entityManager->getPDO();
        $sth = $pdo->prepare(
            "SELECT COUNT(*) FROM role_user ru
             INNER JOIN role r ON r.id = ru.role_id AND r.deleted = 0
             WHERE ru.user_id = ? AND ru.deleted = 0
             AND LOWER(r.name) IN ('director', 'gerente', 'coordinador')"
        );
        $sth->execute([$this->user->getId()]);

        if (!$sth->fetchColumn()) {
            throw new Forbidden('Tu rol no puede contestar esta encuesta.');
        }

        $periodo = $this->entityManager->getRDBRepository('EncasePeriodo')
            ->where(['fechaInicio<=' => $this->hoy(), 'fechaFin>=' => $this->hoy()])
            ->findOne();

        if (!$periodo) {
            throw new Forbidden('No hay un periodo activo.');
        }

        $participante = $this->entityManager->getRDBRepository('EncaseParticipante')
            ->where(['periodoId' => $periodo->getId(), 'usuarioId' => $this->user->getId()])
            ->findOne();

        if ($participante) {
            throw new Forbidden('Ya contestaste la encuesta de este periodo.');
        }

        return $periodo->getId();
    }

    private function preguntas(): array
    {
        $sql = "SELECT p.id, p.pregunta, p.tipo, p.obligatoria, p.opciones,
                c.informacion, c.id AS categoriaId, c.name AS categoria
                FROM encase_pregunta p
                INNER JOIN encase_categoria c ON c.id = p.categoria_id AND c.deleted = 0
                WHERE p.deleted = 0 AND p.activa = 1
                ORDER BY c.orden, p.orden";

        return $this->entityManager->getPDO()->query($sql)->fetchAll(\PDO::FETCH_ASSOC);
    }

    private function claId(): ?string
    {
        $sth = $this->entityManager->getPDO()->prepare(
            "SELECT team_id FROM team_user WHERE user_id = ? AND deleted = 0"
        );
        $sth->execute([$this->user->getId()]);

        foreach ($sth->fetchAll(\PDO::FETCH_COLUMN) as $teamId) {
            if (preg_match('/^CLA\d+$/i', $teamId)) {
                return $teamId;
            }
        }

        return null;
    }

    private function hoy(): string
    {
        $zona = $this->config->get('timeZone') ?: 'America/Caracas';

        return (new \DateTime('now', new \DateTimeZone($zona)))->format('Y-m-d');
    }
}
