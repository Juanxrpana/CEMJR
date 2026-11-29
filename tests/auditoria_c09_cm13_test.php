<?php

$casos = [
	'citas_success' => ['status' => 200, 'ok' => true, 'data' => ['sample' => 'value']],
	'citas_datatables' => [
		'status' => 200,
		'ok' => true,
		'data' => [['id' => 'hashed-id']],
		'draw' => 2,
		'recordsTotal' => 4,
		'recordsFiltered' => 2,
	],
	'citas_error' => ['status' => 409, 'ok' => false, 'data' => null],
	'citas_bad_start' => ['status' => 409, 'ok' => false, 'data' => null],
	'citas_large_length' => ['status' => 409, 'ok' => false, 'data' => null],
	'control_bad_start' => ['status' => 409, 'ok' => false, 'data' => null],
	'control_large_length' => ['status' => 409, 'ok' => false, 'data' => null],
];

$fallos = 0;
foreach ($casos as $caso => $esperado) {
	$comando = escapeshellarg(PHP_BINARY)
		. ' ' . escapeshellarg(__DIR__ . '/auditoria_c09_cm13_probe.php')
		. ' ' . escapeshellarg($caso);
	$lineas = [];
	$codigo = 1;
	exec($comando, $lineas, $codigo);
	$salida = implode("\n", $lineas);
	$marcador = strpos($salida, "\n__STATUS__:");
	$json = $marcador === false ? null : json_decode(substr($salida, 0, $marcador), true);
	$status = $marcador === false
		? null
		: (int)substr($salida, $marcador + strlen("\n__STATUS__:"));

	$correcto = $codigo === 0
		&& is_array($json)
		&& $status === $esperado['status']
		&& ($json['ok'] ?? null) === $esperado['ok']
		&& ($json['data'] ?? null) === $esperado['data']
		&& array_key_exists('error', $json);
	foreach (['draw', 'recordsTotal', 'recordsFiltered'] as $campo) {
		if (array_key_exists($campo, $esperado)) {
			$correcto = $correcto && ($json[$campo] ?? null) === $esperado[$campo];
		}
	}

	printf("%s %s\n", $correcto ? 'ok' : 'FAIL', $caso);
	if (!$correcto) {
		$fallos++;
		printf("  salida: %s\n", $salida);
	}
}

exit($fallos === 0 ? 0 : 1);
