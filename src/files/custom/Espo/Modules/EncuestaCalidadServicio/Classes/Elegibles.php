<?php

namespace Espo\Modules\EncuestaCalidadServicio\Classes;

// Quién debe contestar: director, gerente o coordinador, con oficina y sin rol Casa Nacional.
class Elegibles
{
    public const CONDICION = "
        EXISTS (SELECT 1 FROM role_user a INNER JOIN role ar ON ar.id = a.role_id AND ar.deleted = 0
            WHERE a.user_id = u.id AND a.deleted = 0 AND LOWER(ar.name) IN ('director', 'gerente', 'coordinador'))
        AND NOT EXISTS (SELECT 1 FROM role_user b INNER JOIN role br ON br.id = b.role_id AND br.deleted = 0
            WHERE b.user_id = u.id AND b.deleted = 0 AND LOWER(br.name) = 'casa nacional')
        AND EXISTS (SELECT 1 FROM team_user c INNER JOIN team ct ON ct.id = c.team_id AND ct.deleted = 0
            WHERE c.user_id = u.id AND c.deleted = 0
            AND ct.id NOT REGEXP '^CLA[0-9]+$' AND LOWER(ct.name) <> 'venezuela')";

    public static function incluye(\PDO $pdo, string $userId): bool
    {
        $sth = $pdo->prepare("SELECT 1 FROM user u WHERE u.id = ? AND u.deleted = 0 AND " . self::CONDICION);
        $sth->execute([$userId]);

        return (bool) $sth->fetchColumn();
    }
}
