<?php

namespace Espo\Modules\EncuestaCalidadServicio\Classes;

// Cada pregunta: [texto, subcategoría, escala]. La escala 't' es texto libre.
// Tras editar, usar "Crear preguntas y categorías" en Ajustes.
class BancoPreguntas
{
    // Textos de los valores 1 a 5, en ese orden.
    public const ESCALAS = [
        's' => ['Muy insatisfecho', 'Insatisfecho', 'Neutral', 'Satisfecho', 'Muy satisfecho'],
        'p' => ['Nada probable', 'Poco probable', 'Algo probable', 'Probable', 'Muy probable'],
    ];

    public const LISTA = [
        'Dirección Regional' => [
            'descripcion' => 'El objetivo aquí es medir la confianza en el liderazgo y la visión estratégica.',
            'preguntas' => [
                ['¿Qué tan alineada siente la dirección estratégica actual de la Dirección Regional con la visión de ser la marca más prestigiosa y exitosa de Venezuela?', 'Visión', 's'],
                ['¿Qué opinión le merece la propuesta de valor puesta en marcha en este 2026 **(todas las herramientas de Century 21 Evolution + Centurion)** por parte de CENTURY 21 CN para un manejo estratégico de la gestión en una oficina inmobiliaria?', '', 's'],
                ['Califique la transparencia, proactividad y efectividad de la comunicación de la Dirección Regional sobre el rumbo del negocio y las decisiones importantes **(el boletín mensual: Conexión 21)**', '', 's'],
                ['Déjanos un comentario sobre esta área, por favor', '', 't'],
            ],
        ],
        'Gerencia de Capacitación' => [
            'descripcion' => 'Nos enfocamos en la relevancia y la ejecución del plan de formación.',
            'preguntas' => [
                ['¿Qué tan útiles y actualizados considera los cursos especializados que se han incorporado al 21 Online en la **UNIVERSIDAD CENTURY 21?**', 'Relevancia', 's'],
                ['¿Qué tan útiles y actualizados considera los cursos DAI (cursos de capacitación básica del asesor inmobiliario)?', 'Relevancia', 's'],
                ['¿Cómo califica el apoyo de la Gerencia de Capacitación para implementar las políticas de capacitación?', 'Apoyo', 's'],
                ['¿Cómo califica el seguimiento del Departamento de Capacitación para la formación de sus nuevos asesores?', 'Apoyo', 's'],
                ['Déjanos un comentario sobre esta área, por favor', '', 't'],
            ],
        ],
        'Gerencia de Consultoría' => [
            'descripcion' => 'Aquí medimos la efectividad del soporte directo y la proactividad.',
            'preguntas' => [
                ['¿Cómo califica la velocidad de la resolución de sus problemas por parte del equipo de consultoría, al utilizar los canales formales de soporte (contacto vía WhatsApp o ACR)?', 'Soporte Reactivo', 's'],
                ['¿Cómo califica la calidad de la resolución de sus problemas por parte del equipo de consultoría, al utilizar los canales formales de soporte (contacto vía WhatsApp)?', 'Soporte Reactivo', 's'],
                ['¿Siente que su consultor le ofrece un apoyo proactivo para mejorar la gestión y rentabilidad de su franquicia?', 'Soporte Proactivo', 's'],
                ['¿Percibe que el equipo de consultoría está capacitado y conoce a fondo los procesos clave de su negocio (reclutamiento, gestión, ventas)?', 'Calidad de Servicio', 's'],
                ['Déjanos un comentario sobre esta área, por favor', '', 't'],
            ],
        ],
        'Gerencia de Mercadeo y Publicidad' => [
            'descripcion' => 'Evaluamos las herramientas entregadas y el posicionamiento de la marca.',
            'preguntas' => [
                ['¿Qué tan útil es la herramienta: **análisis para una venta exitosa (AVE)** como herramienta para impulsar la obtención de la exclusiva como elemento estratégico de negocio?', 'Inteligencia de Mercado', 's'],
                ['¿Cómo califica la calidad y relevancia del contenido para redes sociales que impulsa Casa Nacional a través de: Instagram, Facebook, TikTok y LinkedIn?', 'Soporte de Marca', 's'],
                ['¿Qué tan valioso considera el nuevo espacio de mercadeo interno llamado: Endomarketing para usarlo con su equipo de trabajo a lo interno de su oficina?', 'Innovación', 's'],
                ['Déjanos un comentario sobre esta área, por favor', '', 't'],
            ],
        ],
        'Gerencia de Administración' => [
            'descripcion' => 'El foco es la eficiencia de los procesos y la atención.',
            'preguntas' => [
                ['¿Cómo califica la eficiencia y claridad de los procesos administrativos (facturación)?', 'Procesos', 's'],
                ['¿Cómo califica la eficiencia y claridad de los procesos administrativos (avisos de cobro)?', 'Procesos', 's'],
                ['¿Cómo califica la eficiencia y claridad de los procesos administrativos (Ranking en el 21 Online)?', 'Procesos', 's'],
                ['Califique la calidad, amabilidad y tiempo de respuesta del personal de cobranza ante sus consultas o requerimientos', 'Atención', 's'],
                ['Califique la calidad, amabilidad y tiempo de respuesta de la coordinación de administración ante sus consultas o requerimientos.', 'Atención', 's'],
                ['Déjanos un comentario sobre esta área, por favor', '', 't'],
            ],
        ],
        'Gerencia de Tecnología' => [
            'descripcion' => 'Medimos la fiabilidad de las plataformas tecnológicas y el impacto de las nuevas implementaciones en el negocio de tu oficina.',
            'preguntas' => [
                ['¿Cómo califica el sistema automatizado de selección de asesores inmobiliarios con IA?', 'Plataforma Core', 's'],
                ['¿Cómo califica Centurión como herramienta de inteligencia de mercado, estadística de mercado y mercadeo?', 'Plataforma Core', 's'],
                ['¿Cómo califica las herramientas de Estadísticas por metro cuadrado y tendencias trimestrales de mercado por CLA que tenemos en la Plataforma de Gestión?', 'Nuevas Herramientas', 's'],
                ['¿Cómo califica el módulo de competencias: Liderazgo, competencias técnicas del Asesor y Gerente presentes en la Plataforma de Gestión?', 'Nuevas Herramientas', 's'],
                ['¿Cómo califica el módulo de Encuesta de calidad de servicio?', 'Nuevas Herramientas', 's'],
                ['Al reportar un problema técnico, ¿cómo califica la efectividad y el tiempo de respuesta del equipo de tecnología?', 'Soporte Técnico', 's'],
                ['Déjanos un comentario sobre esta área, por favor', '', 't'],
            ],
        ],
        'Eventos' => [
            'descripcion' => 'Eventos no está en el plan estratégico pero igualmente queremos conocer su opinión con preguntas generales basadas en la filosofía de marca.',
            'preguntas' => [
                ['¿Cómo califica la organización del evento corporativo AAA realizado en el 2026?', 'Calidad', 's'],
                ['¿Considera que el contenido (charlas, talleres) en el evento del AAA aporta valor a su negocio y refuerza el prestigio de la marca?', 'Valor', 's'],
                ['¿Cómo califica las capacitaciones previas a la convención?', 'Calidad', 's'],
                ['¿Qué tan probable es que recomiende la franquicia CENTURY 21 a otro colega del sector inmobiliario?', '', 'p'],
                ['¿Cuál es la razón principal de su calificación?', '', 't'],
            ],
        ],
    ];
}
