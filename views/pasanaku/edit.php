<?php
require_once __DIR__ . '/../layout/helpers.php';
$pageTitle  = 'Editar pasanaku';
$crumb      = $pasanaku['nombre'];
$backUrl    = '?page=pasanaku&action=detail&id=' . (int)$pasanaku['id'];
$hideTabbar = true;
require __DIR__ . '/../layout/header.php';

$formAction  = '?page=pasanaku&action=update';
$submitLabel = 'Guardar cambios';
$cancelUrl   = $backUrl;
$hiddenId    = $pasanaku['id'];
$values = [
  'nombre'       => $_POST['nombre'] ?? $pasanaku['nombre'],
  'monto'        => $_POST['monto'] ?? (float)$pasanaku['monto_contribucion'],
  'periodo'      => $_POST['periodo'] ?? $pasanaku['periodo'],
  'fecha_inicio' => $_POST['fecha_inicio'] ?? $pasanaku['fecha_inicio'],
];
require __DIR__ . '/_form.php';
require __DIR__ . '/../layout/footer.php';
