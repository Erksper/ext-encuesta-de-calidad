<?php

namespace Espo\Modules\EncuestaCalidadServicio\Controllers;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Utils\Config;
use Espo\Entities\User;
use Espo\Modules\EncuestaCalidadServicio\Classes\Elegibles;
use Espo\ORM\EntityManager;

class CalidadServicioPendientes
{
    // Completar cuando se aprueben las plantillas en Meta.
    private const PLANTILLA_INVITACION = 'evaluacion_a_casa_nacional_2026';
    private const PLANTILLA_RECORDATORIO = 'evaluacion_a_casa_nacional_2026';

    public function __construct(
        private EntityManager $entityManager,
        private User $user,
        private Config $config
    ) {
        $sth = $entityManager->getPDO()->prepare(
            "SELECT COUNT(*) FROM role_user ru
             INNER JOIN role r ON r.id = ru.role_id AND r.deleted = 0
             WHERE ru.user_id = ? AND ru.deleted = 0 AND LOWER(r.name) = 'casa nacional'"
        );
        $sth->execute([$user->getId()]);

        if (!$user->isAdmin() && !$sth->fetchColumn()) {
            throw new Forbidden('No tiene permisos para ver los pendientes.');
        }
    }

    public function getActionLista(Request $request): array
    {
        $periodo = $this->periodoActivo();

        return [
            'hayPeriodo' => (bool) $periodo,
            'modoPrueba' => (bool) $this->config->get('encaseWhatsappModoPrueba'),
            'ultimoEnvioGeneral' => $periodo?->get('fechaUltimoEnvioGeneral'),
            'usuarios' => $periodo ? $this->pendientes($periodo->getId()) : [],
        ];
    }

    public function postActionEnviarTodos(Request $request): array
    {
        $periodo = $this->periodoObligatorio();
        $prueba = (bool) $this->config->get('encaseWhatsappModoPrueba');

        if (!$prueba) {
            $this->validarEspera($periodo->get('fechaUltimoEnvioGeneral'), (int) ($this->config->get('encaseEsperaGeneral') ?? 1440));

            // Se marca antes de enviar para que no se dispare dos veces.
            $periodo->set('fechaUltimoEnvioGeneral', date('Y-m-d H:i:s'));
            $this->entityManager->saveEntity($periodo);
        }

        // En modo de prueba solo se envía a los teléfonos de Ajustes.
        $destinatarios = $prueba
            ? array_map(
                fn ($t) => ['nombre' => $this->user->get('name'), 'telefono' => $t],
                $this->config->get('encaseTelefonosPrueba') ?? []
            )
            : $this->pendientes($periodo->getId());

        set_time_limit(0);
        $enviados = 0;
        $errores = [];

        foreach ($destinatarios as $d) {
            $error = $this->enviar(self::PLANTILLA_INVITACION, $d, $periodo);

            if ($error) {
                $errores[] = $d['nombre'] . ': ' . $error;
                continue;
            }

            $enviados++;
        }

        return ['enviados' => $enviados, 'errores' => $errores];
    }

    public function postActionEnviarUno(Request $request): array
    {
        $periodo = $this->periodoObligatorio();
        $userId = (string) ($request->getParsedBody()->userId ?? '');
        $destino = array_column($this->pendientes($periodo->getId()), null, 'id')[$userId] ?? null;

        if (!$destino) {
            throw new BadRequest('El usuario no está pendiente.');
        }

        $prueba = (bool) $this->config->get('encaseWhatsappModoPrueba');
        $mensaje = $this->entityManager->getRDBRepository('EncaseMensaje')
            ->where(['periodoId' => $periodo->getId(), 'usuarioId' => $userId])
            ->findOne();

        if ($prueba) {
            $destino['telefono'] = ($this->config->get('encaseTelefonosPrueba') ?? [])[0] ?? null;
        } else {
            $this->validarEspera($mensaje?->get('fechaUltimoEnvio'), (int) ($this->config->get('encaseEsperaIndividual') ?? 360));
        }

        $error = $this->enviar(self::PLANTILLA_RECORDATORIO, $destino, $periodo);

        if ($error) {
            return ['enviados' => 0, 'errores' => [$error]];
        }

        if (!$prueba) {
            $mensaje ??= $this->entityManager->getNewEntity('EncaseMensaje');
            $mensaje->set([
                'periodoId' => $periodo->getId(),
                'usuarioId' => $userId,
                'fechaUltimoEnvio' => date('Y-m-d H:i:s'),
            ]);
            $this->entityManager->saveEntity($mensaje);
        }

        return ['enviados' => 1, 'errores' => []];
    }

    private function periodoActivo()
    {
        $zona = $this->config->get('timeZone') ?: 'America/Caracas';
        $hoy = (new \DateTime('now', new \DateTimeZone($zona)))->format('Y-m-d');

        return $this->entityManager->getRDBRepository('EncasePeriodo')
            ->where(['fechaInicio<=' => $hoy, 'fechaFin>=' => $hoy])
            ->findOne();
    }

    private function periodoObligatorio()
    {
        return $this->periodoActivo() ?? throw new BadRequest('No hay un periodo activo.');
    }

    private function pendientes(string $periodoId): array
    {
        $sth = $this->entityManager->getPDO()->prepare(
            "SELECT u.id,
                TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) AS nombre,
                GROUP_CONCAT(DISTINCT r.name SEPARATOR ', ') AS rol,
                (SELECT GROUP_CONCAT(t.name SEPARATOR ', ') FROM team_user tu
                    INNER JOIN team t ON t.id = tu.team_id AND t.deleted = 0
                    WHERE tu.user_id = u.id AND tu.deleted = 0
                    AND t.id NOT REGEXP '^CLA[0-9]+$' AND LOWER(t.name) <> 'venezuela') AS oficina
             FROM user u
             INNER JOIN role_user ru ON ru.user_id = u.id AND ru.deleted = 0
             INNER JOIN role r ON r.id = ru.role_id AND r.deleted = 0
             WHERE u.deleted = 0 AND u.is_active = 1
             AND LOWER(r.name) IN ('director', 'gerente', 'coordinador')
             AND " . Elegibles::CONDICION . "
             AND NOT EXISTS (SELECT 1 FROM encase_participante p
                WHERE p.usuario_id = u.id AND p.periodo_id = ? AND p.deleted = 0)
             GROUP BY u.id, u.first_name, u.last_name
             ORDER BY oficina, nombre"
        );
        $sth->execute([$periodoId]);

        return array_map(function ($fila) use ($periodoId) {
            $usuario = $this->entityManager->getEntityById('User', $fila['id']);

            $mensaje = $this->entityManager->getRDBRepository('EncaseMensaje')
                ->where(['periodoId' => $periodoId, 'usuarioId' => $fila['id']])
                ->findOne();

            return $fila + [
                'telefono' => $usuario?->get('phoneNumber'),
                'ultimoEnvio' => $mensaje?->get('fechaUltimoEnvio'),
            ];
        }, $sth->fetchAll(\PDO::FETCH_ASSOC));
    }

    private function validarEspera(?string $ultimo, int $minutos): void
    {
        if (!$ultimo) {
            return;
        }

        $restan = $minutos - intdiv(time() - strtotime($ultimo . ' UTC'), 60);

        if ($restan > 0) {
            throw new BadRequest("Ya se envió. Espera $restan minutos.");
        }
    }

    /** Parámetros de la plantilla: ajustar aquí cuando se conozcan. */
    private function parametros(array $destino, $periodo): array
    {
        return [$destino['nombre']]; // {{1}}: nombre del usuario
    }

    /** Devuelve null si se envió, o el motivo del error. */
    private function enviar(string $plantilla, array $destino, $periodo): ?string
    {
        if ($plantilla === '') {
            return 'Falta configurar el nombre de la plantilla.';
        }

        $telefono = preg_replace('/\D/', '', (string) ($destino['telefono'] ?? ''));

        if (preg_match('/^0\d{10}$/', $telefono)) {
            $telefono = '58' . substr($telefono, 1);
        }

        if (!preg_match('/^\d{10,15}$/', $telefono)) {
            return 'Sin teléfono válido.';
        }

        $token = $this->config->get('whatsappToken');
        $numeroId = $this->config->get('whatsappPhoneNumberId');

        if (!$token || !$numeroId) {
            return 'Falta whatsappToken o whatsappPhoneNumberId.';
        }

        $parametros = [];

        foreach ($this->parametros($destino, $periodo) as $i => $valor) {
            $parametros[] = ['type' => 'text', 'parameter_name' => (string) ($i + 1), 'text' => (string) $valor];
        }

        $ch = curl_init('https://graph.facebook.com/v24.0/' . $numeroId . '/messages');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode([
                'messaging_product' => 'whatsapp',
                'to' => $telefono,
                'type' => 'template',
                'template' => [
                    'name' => $plantilla,
                    'language' => ['code' => 'ES'],
                    'components' => [['type' => 'BODY', 'parameters' => $parametros]],
                ],
            ]),
        ]);

        $respuesta = curl_exec($ch);
        $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($codigo >= 200 && $codigo < 300) {
            return null;
        }

        return json_decode((string) $respuesta, true)['error']['message'] ?? "Error HTTP $codigo";
    }
}
