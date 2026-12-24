<?php
require_once __DIR__ . '/../models/Pasanaku.php';
require_once __DIR__ . '/../models/Participante.php';
require_once __DIR__ . '/../models/Pago.php';
require_once __DIR__ . '/../models/Entrega.php';

class DashboardController {
    public static function index(): void {
        $pasanakus = Pasanaku::activos();

        // Enrich each pasanaku with what its card shows.
        foreach ($pasanakus as &$pk) {
            $pk['participantes'] = array_values(array_filter(
                Participante::byPasanaku($pk['id']), fn($p) => $p['activo']
            ));
            $prog = Pasanaku::progreso(count($pk['participantes']), array_column(Entrega::byPasanaku($pk['id']), 'ronda'));
            $pk['completo']      = $prog['completo'];
            $pk['entregadas']    = $prog['entregadas'];
            $pk['ronda_actual']  = $prog['enCurso'];
            $pk['pagados_ronda'] = $prog['enCurso'] ? Pago::countPagados($pk['id'], $prog['enCurso']) : 0;
            $pk['receptor']      = Participante::receptor($pk['participantes'], $prog['enCurso']);
        }
        unset($pk);

        require __DIR__ . '/../views/dashboard/index.php';
    }
}
