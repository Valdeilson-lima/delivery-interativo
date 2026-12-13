<?php
$e ??= static function ($value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$asset ??= static function (string $path): string {
	return $path;
};
?>
<!DOCTYPE html>
<html>

<head>
	<title><?= $e($configSistema['nome_sistema'] ?? ($app['nome'] ?? 'Delivery Interativo')) ?></title>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<!-- Mobile Metas -->
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
	<!-- Site Metas -->
	<meta name="keywords" content="<?= $e($app['meta']['keywords'] ?? '') ?>" />
	<meta name="description" content="<?= $e($app['meta']['description'] ?? '') ?>" />
	<meta name="author" content="<?= $e($app['meta']['author'] ?? '') ?>" />

	<link rel="shortcut icon" href="<?= $e($asset('img/' . ($configSistema['favicon_sistema'] ?? 'favicon.png'))) ?>" type="image/x-icon">


	<!-- CSS only -->
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-0evHe/X+R7YkIZDRvuzKMRqM+OrBnVFBL6DOitfPri4tjfHxaWutUpFmBp4vmVor" crossorigin="anonymous">

	<!-- JavaScript Bundle with Popper -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/js/bootstrap.bundle.min.js" integrity="sha384-pprn3073KE6tl6bjs2QrFaJGz5/SUsLqktiwsUTF55Jfv3qYSDhgCecCxMW52nD2" crossorigin="anonymous"></script>

	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.3/font/bootstrap-icons.css">

	<link rel="stylesheet" type="text/css" href="<?= $e($asset('css/style.css')) ?>">
	<link rel="stylesheet" type="text/css" href="<?= $e($asset('css/modern-ui.css')) ?>">

	<script src="<?= $e($asset('js/jquery-3.4.1.min.js')) ?>"></script>
	<script type="text/javascript">
		window.showToast = function(msg, tipo) {
			var box = document.getElementById('di-toast-container');
			if (!box) {
				box = document.createElement('div');
				box.id = 'di-toast-container';
				box.className = 'di-toast-container';
				document.body.appendChild(box);
			}
			var el = document.createElement('div');
			el.className = 'di-toast ' + (tipo === 'ok' ? 'di-toast-ok' : 'di-toast-warn');
			el.textContent = msg;
			box.appendChild(el);
			setTimeout(function() {
				el.style.opacity = '0';
				el.style.transition = 'opacity 0.25s ease';
				setTimeout(function() {
					el.remove();
				}, 260);
			}, 3200);
		};
	</script>


</head>

<body>