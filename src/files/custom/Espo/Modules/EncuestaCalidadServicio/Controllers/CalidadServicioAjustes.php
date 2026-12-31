<?php

namespace Espo\Modules\EncuestaCalidadServicio\Controllers;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\Config\ConfigWriter;
use Espo\Entities\User;
use Espo\Modules\EncuestaCalidadServicio\Classes\BancoPreguntas;
use Espo\ORM\EntityManager;

class CalidadServicioAjustes
{
    public function __construct(
        private EntityManager $entityManager,
        private User $user,
        private Config $config,
        private ConfigWriter $configWriter
    ) {
        if (!$this->user->isAdmin()) {
            throw new Forbidden('Solo administradores.');
        }
    }

    public function getActionDatos(Request $request): array
    {
        return [
            'modoPrueba' => (bool) $this->config->get('encaseWhatsappModoPrueba'),
            'telefonos' => $this->config->get('encaseTelefonosPrueba') ?? [],
            'esperaGeneral' => $this->config->get('encaseEsperaGeneral') ?? 1440,
            'esperaIndividual' => $this->config->get('encaseEsperaIndividual') ?? 360,
        ];
    }

    public function postActionGuardar(Request $request): array
    {
        $data = $request->getParsedBody();
        $modoPrueba = !empty($data->modoPrueba);
        $telefonos = [];

        foreach ((array) ($data->telefonos ?? []) as $telefono) {
            $limpio = preg_replace('/[\s\-().]/', '', (string) $telefono);

            if ($limpio === '') {
                continue;
            }

            if (!preg_match('/^\+?\d{10,15}$/', $limpio)) {
                throw new BadRequest("Teléfono no válido: $telefono");
            }

            $telefonos[] = $limpio;
        }

        if ($modoPrueba && !$telefonos) {
            throw new BadRequest('Agrega al menos un teléfono para activar el modo de prueba.');
        }

        foreach (['esperaGeneral', 'esperaIndividual'] as $campo) {
            $valor = filter_var($data->$campo ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

            if ($valor === false) {
                throw new BadRequest('Los tiempos de reenvío deben ser minutos enteros (0 o más).');
            }

            $this->configWriter->set('encase' . ucfirst($campo), $valor);
        }

        $this->configWriter->set('encaseWhatsappModoPrueba', $modoPrueba);
        $this->configWriter->set('encaseTelefonosPrueba', array_values(array_unique($telefonos)));
        $this->configWriter->save();

        return ['success' => true];
    }

    public function postActionCrearPreguntas(Request $request): array
    {
        return $this->entityManager->getTransactionManager()->run(function () {
            $vigentes = [];
            $creadas = 0;
            $ordenCategoria = 0;

            foreach (BancoPreguntas::LISTA as $nombre => $datos) {
                $categoria = $this->entityManager->getRDBRepository('EncaseCategoria')
                    ->where(['name' => $nombre])
                    ->findOne() ?? $this->entityManager->getNewEntity('EncaseCategoria');

                $categoria->set([
                    'name' => $nombre,
                    'informacion' => $datos['descripcion'],
                    'orden' => ++$ordenCategoria,
                ]);
                $this->entityManager->saveEntity($categoria);

                foreach ($datos['preguntas'] as $i => [$texto, $subcategoria, $escala]) {
                    $clave = [
                        'categoriaId' => $categoria->getId(),
                        'tipo' => $escala === 't' ? 'texto' : 'seleccion_simple',
                    ];

                    // Si cambian los textos de la escala se crea otra pregunta
                    // y las respuestas anteriores conservan los suyos.
                    $opciones = $escala === 't' ? [] : BancoPreguntas::ESCALAS[$escala];
                    $pregunta = null;

                    foreach ($this->entityManager->getRDBRepository('EncasePregunta')->where($clave)->find() as $candidata) {
                        if (str_replace('**', '', $candidata->get('pregunta')) === str_replace('**', '', $texto)
                            && ($candidata->get('opciones') ?? []) === $opciones
                        ) {
                            $pregunta = $candidata;
                            break;
                        }
                    }

                    if (!$pregunta) {
                        $pregunta = $this->entityManager->getNewEntity('EncasePregunta');
                        $creadas++;
                    }

                    $pregunta->set($clave + [
                        'name' => mb_substr(str_replace('**', '', $texto), 0, 250),
                        'pregunta' => $texto,
                        'subcategoria' => $subcategoria,
                        'opciones' => $opciones,
                        'obligatoria' => true,
                        'orden' => $i + 1,
                        'activa' => true,
                    ]);
                    $this->entityManager->saveEntity($pregunta);
                    $vigentes[] = $pregunta->getId();
                }
            }

            // Las que ya no están en la lista se desactivan, no se borran (historial).
            $anteriores = $this->entityManager->getRDBRepository('EncasePregunta')
                ->where(['activa' => true, 'id!=' => $vigentes])
                ->find();

            $desactivadas = 0;

            foreach ($anteriores as $pregunta) {
                $pregunta->set('activa', false);
                $this->entityManager->saveEntity($pregunta);
                $desactivadas++;
            }

            return ['creadas' => $creadas, 'desactivadas' => $desactivadas];
        });
    }
}
