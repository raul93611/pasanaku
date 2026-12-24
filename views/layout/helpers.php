<?php
// View helpers shared by every screen (login included).

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function initials(string $name): string {
  $parts = preg_split('/\s+/', trim($name));
  $ini = '';
  foreach (array_slice($parts, 0, 2) as $p) { $ini .= mb_strtoupper(mb_substr($p, 0, 1)); }
  return $ini ?: '?';
}

function formatBs(float $n): string { return 'Bs ' . number_format($n, 0, ',', '.'); }

// Stable pastel tone per name, so the same person always gets the same avatar colour.
function avatar(string $name, string $size = ''): string {
  static $tones = [
    ['#E8F5E9', '#1B5E20'], ['#FEF3C7', '#92400E'], ['#E0F2FE', '#075985'], ['#F3E8FF', '#6B21A8'],
    ['#FCE7F3', '#9D174D'], ['#E0E7FF', '#3730A3'], ['#CCFBF1', '#115E59'], ['#FFEDD5', '#9A3412'],
  ];
  [$bg, $fg] = $tones[crc32($name) % count($tones)];
  return '<span class="avatar ' . $size . '" style="background:' . $bg . ';color:' . $fg . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

const MESES_CORTOS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const MESES_LARGOS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
const PERIODOS = ['semanal' => 'Semanal', 'quincenal' => 'Quincenal', 'mensual' => 'Mensual'];

// "21 dic 2026"
function fechaCorta(?string $date): string {
  if (!$date) return '—';
  $t = strtotime($date);
  return date('j', $t) . ' ' . MESES_CORTOS[date('n', $t) - 1] . ' ' . date('Y', $t);
}

// "lunes 21 de diciembre"
function fechaHoy(): string {
  return DIAS[(int)date('w')] . ' ' . date('j') . ' de ' . MESES_LARGOS[date('n') - 1];
}

// Scheduled date of round $r, from the start date and the period.
function fechaRonda(string $inicio, string $periodo, int $r): string {
  $d = new DateTime($inicio);
  $n = max(0, $r - 1);
  $step = ['semanal' => "P{$n}W", 'quincenal' => 'P' . ($n * 2) . 'W', 'mensual' => "P{$n}M"][$periodo] ?? "P{$n}M";
  $d->add(new DateInterval($step));
  return fechaCorta($d->format('Y-m-d'));
}

// Status chip shared by dashboard cards and the detail header.
function estadoPasanaku(int $n, bool $completo, int $pagados): array {
  if ($n === 0)           return ['Sin participantes', 'chip-gray', null];
  if ($completo)          return ['Completado', 'chip-solid', 'bi-trophy-fill'];
  if ($pagados >= $n)     return ['Listo para entregar', 'chip-green', null];
  $f = $n - $pagados;
  return [$f . ($f === 1 ? ' pago pendiente' : ' pagos pendientes'), 'chip-amber', null];
}

function statusChip(array $estado): string {
  [$label, $cls, $icon] = $estado;
  $lead = $icon ? '<i class="bi ' . $icon . '" aria-hidden="true"></i>' : '<span class="dot"></span>';
  return '<span class="chip ' . $cls . '" data-testid="status-chip">' . $lead . e($label) . '</span>';
}

function emptyState(string $icon, string $title, string $text, string $action = '', string $extra = ''): string {
  return '<div class="empty ' . $extra . '"><div class="empty-ico"><i class="bi ' . $icon . '" aria-hidden="true"></i></div>'
    . '<h3>' . e($title) . '</h3><p>' . e($text) . '</p>' . $action . '</div>';
}

/* Bottom-sheet chrome (bottom sheet on phones, centred dialog on desktop).
   Usage:
     <?= sheetOpen('modal-x', 'form', 'method="POST" action="…"') ?>
       <h2 id="modal-x-title">Título</h2><p>Descripción opcional</p>
     <?= sheetHeadEnd() ?>
       …body…
       <div class="sheet-foot">…</div>
     <?= sheetClose() ?>
   The <h2> id must be "{id}-title" (the dialog's aria-labelledby). */
function sheetOpen(string $id, string $tag = 'div', string $attrs = ''): string {
  $GLOBALS['__sheetTags'][] = $tag;
  return '<div class="sheet-overlay" id="' . e($id) . '"><div class="sheet-bg"></div>'
    . '<' . $tag . ' class="sheet" role="dialog" aria-modal="true" aria-labelledby="' . e($id) . '-title" ' . $attrs . '>'
    . '<div class="grab" aria-hidden="true"></div><div class="sheet-head"><div>';
}
function sheetHeadEnd(): string {
  return '</div><button type="button" class="icon-btn" data-close-modal aria-label="Cerrar"><i class="bi bi-x-lg"></i></button></div>';
}
function sheetClose(): string {
  return '</' . array_pop($GLOBALS['__sheetTags']) . '></div>';
}
