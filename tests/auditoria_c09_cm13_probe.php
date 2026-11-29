<?php

require __DIR__ . '/../src/controllers/ControllerCitas.php';
require __DIR__ . '/../src/controllers/ControllerControl.php';

$caso = $argv[1] ?? $_GET['case'] ?? '';
if (PHP_SAPI === 'cli') {
	register_shutdown_function(static function (): void {
		fwrite(STDOUT, "\n__STATUS__:" . http_response_code());
	});
}

switch ($caso) {
	case 'citas_success':
		responderJson(['sample' => 'value']);
		break;
	case 'citas_datatables':
		responderJson([
			'draw' => 2,
			'recordsTotal' => 4,
			'recordsFiltered' => 2,
			'data' => [['id' => 'hashed-id']],
		]);
		break;
	case 'citas_error':
		responderJson(['ok' => false, 'error' => 'Solicitud inválida.']);
		break;
	case 'control_header':
		responderJsonControl(['ok' => true, 'data' => ['ready' => true]]);
		exit;
	case 'control_forbidden_header':
		http_response_code(403);
		responderJsonControl(['ok' => false, 'error' => 'Prohibido.']);
		exit;
	case 'citas_bad_start':
		validarPaginacionCitas('-1', '10');
		break;
	case 'citas_large_length':
		validarPaginacionCitas('0', '100000');
		break;
	case 'control_bad_start':
		$_GET = ['start' => '-1', 'length' => '10'];
		returnSistomasPaciente();
		break;
	case 'control_large_length':
		$_GET = ['start' => '0', 'length' => '100000'];
		returnSistomasPaciente();
		break;
	default:
		fwrite(STDERR, "Caso desconocido.\n");
		exit(2);
}
