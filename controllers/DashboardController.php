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
            $n = count($pk['participantes']);
            $entregadas = array_map('intval', array_column(Entrega::byPasanaku($pk['id']), 'ronda'));

            // Round in progress: the first one not delivered yet (the last one when all are).
            $enCurso = 0;
            for ($r = 1; $r <= $n; $r++) {
                if (!in_array($r, $entregadas, true)) { $enCurso = $r; break; }
            }
            $pk['completo']    = $n > 0 && $enCurso === 0;
            $pk['ronda_actual'] = $pk['completo'] ? $n : $enCurso;
            $pk['entregadas']  = count(array_unique($entregadas));
            $pk['pagados_ronda'] = $pk['ronda_actual'] ? Pago::countPagados($pk['id'], $pk['ronda_actual']) : 0;

            $pk['receptor'] = null;
            foreach ($pk['participantes'] as $p) {
                if ((int)$p['orden'] === $pk['ronda_actual']) { $pk['receptor'] = $p; break; }
            }
        }
        unset($pk);

        require __DIR__ . '/../views/dashboard/index.php';
    }
}
