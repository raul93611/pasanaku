<?php
require_once __DIR__ . '/../layout/helpers.php';
$pageTitle  = 'Nuevo pasanaku';
$crumb      = 'Inicio';
$backUrl    = '?page=dashboard';
$hideTabbar = true;
require __DIR__ . '/../layout/header.php';

$formAction  = '?page=pasanaku&action=store';
$submitLabel = 'Crear pasanaku';
$cancelUrl   = '?page=dashboard';
$values = [
  'nombre'       => $_POST['nombre'] ?? '',
  'monto'        => $_POST['monto'] ?? '',
  'periodo'      => $_POST['periodo'] ?? 'mensual',
  'fecha_inicio' => $_POST['fecha_inicio'] ?? date('Y-m-d'),
];
require __DIR__ . '/_form.php';
require __DIR__ . '/../layout/footer.php';
