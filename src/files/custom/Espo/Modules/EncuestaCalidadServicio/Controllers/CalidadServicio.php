<?php

namespace Espo\Modules\EncuestaCalidadServicio\Controllers;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Utils\Config;
use Espo\Entities\User;
use Espo\Modules\EncuestaCalidadServicio\Classes\Elegibles;
use Espo\ORM\EntityManager;

class CalidadServicio
{
    public function __construct(
        private EntityManager $entityManager,
        private User $user,
        private Config $config
    ) {}

    public function getActionEstado(Request $request): array
    {
        $roles = $this->roles();
        $casaNacional = $this->esCasaNacional($roles);
        $hoy = $this->hoy();

        // El periodo vigente o, si no hay, el próximo programado.
        $periodo = $this->entityManager->getRDBRepository('EncasePeriodo')
            ->where(['fechaFin>=' => $hoy])
            ->order('fechaInicio')
            ->findOne();

        $yaContesto = $periodo && $this->entityManager->getRDBRepository('EncaseParticipante')
            ->where(['periodoId' => $periodo->getId(), 'usuarioId' => $this->user->getId()])
            ->findOne();

        return [
            'yaContesto' => (bool) $yaContesto,
            'esCasaNacional' => $casaNacional,
            'puedeContestar' => Elegibles::incluye($this->entityManager->getPDO(), $this->user->getId()),
            'esAdmin' => $this->user->isAdmin(),
            'periodo' => $periodo ? [
                'id' => $periodo->getId(),
                'fechaInicio' => $periodo->get('fechaInicio'),
                'fechaFin' => $periodo->get('fechaFin'),
                'activo' => $periodo->get('fechaInicio') <= $hoy,
            ] : null,
        ];
    }

    public function postActionGuardarPeriodo(Request $request): array
    {
        if (!$this->esCasaNacional($this->roles())) {
            throw new Forbidden('No tiene permisos para gestionar periodos.');
        }

        $data = $request->getParsedBody();
        $id = $data->periodoId ?? null;
        $inicio = (string) ($data->fechaInicio ?? '');
        $fin = (string) ($data->fechaFin ?? '');
        $periodo = $id
            ? $this->entityManager->getEntityById('EncasePeriodo', $id)
            : $this->entityManager->getNewEntity('EncasePeriodo');

        if (!$periodo) {
            throw new BadRequest('El periodo indicado no existe.');
        }

        // Al editar, la fecha de inicio no cambia.
        if ($id) {
            $inicio = $periodo->get('fechaInicio');
        }

        $formato = '/^\d{4}-\d{2}-\d{2}$/';

        if (!preg_match($formato, $inicio) || !preg_match($formato, $fin) || $inicio >= $fin) {
            throw new BadRequest('La fecha de inicio debe ser anterior a la fecha de fin.');
        }

        if (!$id && $inicio < $this->hoy()) {
            throw new BadRequest('La fecha de inicio no puede ser anterior a hoy.');
        }

        if ($fin < $this->hoy()) {
            throw new BadRequest('La fecha de fin no puede estar en el pasado.');
        }

        $repositorio = $this->entityManager->getRDBRepository('EncasePeriodo');
        $filtro = ['fechaInicio<=' => $fin, 'fechaFin>=' => $inicio];

        if ($id) {
            $filtro['id!='] = $id;
        }

        if ($repositorio->where($filtro)->findOne()) {
            throw new BadRequest('Las fechas se cruzan con otro periodo.');
        }

        $periodo->set([
            'name' => "Periodo $inicio al $fin",
            'fechaInicio' => $inicio,
            'fechaFin' => $fin,
        ]);
        $this->entityManager->saveEntity($periodo);

        return ['success' => true];
    }

    private function hoy(): string
    {
        $zona = $this->config->get('timeZone') ?: 'America/Caracas';

        return (new \DateTime('now', new \DateTimeZone($zona)))->format('Y-m-d');
    }

    private function roles(): array
    {
        $sth = $this->entityManager->getPDO()->prepare(
            "SELECT LOWER(r.name) FROM role_user ru
             INNER JOIN role r ON r.id = ru.role_id AND r.deleted = 0
             WHERE ru.user_id = ? AND ru.deleted = 0"
        );
        $sth->execute([$this->user->getId()]);

        return $sth->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function esCasaNacional(array $roles): bool
    {
        return $this->user->isAdmin() || in_array('casa nacional', $roles);
    }
}
