<?php
$asset = $asset ?? static fn(string $path): string => function_exists('asset')
	? asset($path)
	: '/assets/' . ltrim($path, '/');
?>
<!DOCTYPE html>
<html>
<head>
	<title><?= $e($configSistema['nome_sistema'] ?? 'Delivery Interativo') ?></title>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
	<link rel="shortcut icon" href="<?= $e($asset('img/' . ($configSistema['favicon_sistema'] ?? 'favicon.png'))) ?>" type="image/x-icon">

	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-0evHe/X+R7YkIZDRvuzKMRqM+OrBnVFBL6DOitfPri4tjfHxaWutUpFmBp4vmVor" crossorigin="anonymous">
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/js/bootstrap.bundle.min.js" integrity="sha384-pprn3073KE6tl6bjs2QrFaJGz5/SUsLqktiwsUTF55Jfv3qYSDhgCecCxMW52nD2" crossorigin="anonymous"></script>

	<link rel="stylesheet" type="text/css" href="<?= $e($asset('css/login.css')) ?>">
</head>
<body>
	<div class="container mt-5">
		<div class="row d-flex justify-content-center">
			<div class="col-md-4">
				<div class="card px-5 py-5" id="form1">
					<div class="form-data">
						<div class="logo">
							<img src="<?= $e($asset('img/' . ($configSistema['logo_sistema'] ?? 'logo.png'))) ?>" width="100px">
						</div>

						<?php if ($tokenValido): ?>
							<form method="POST" action="<?= $e($url('sistema/redefinir-senha')) ?>">
								<input type="hidden" name="token" value="<?= $e($token) ?>">
								<div class="forms-inputs mb-4">
									<span>Nova Senha</span>
									<input autocomplete="new-password" type="password" class="form-control" name="senha" required>
								</div>
								<div class="forms-inputs mb-4">
									<span>Confirmar Senha</span>
									<input autocomplete="new-password" type="password" class="form-control" name="conf_senha" required>
								</div>
								<div class="mb-3">
									<button type="submit" class="btn btn-dark w-100">Redefinir Senha</button>
								</div>
								<div class="mb-3" align="center">
									<a href="<?= $e($url('sistema')) ?>" class="link-rec">Voltar ao Login</a>
								</div>
							</form>
						<?php else: ?>
							<div class="text-center mt-4">
								<p class="text-danger mb-4">Link de redefinição inválido ou expirado.</p>
								<a href="<?= $e($url('sistema')) ?>" class="btn btn-dark w-100 d-flex align-items-center justify-content-center">Voltar ao Login</a>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
</body>
</html>
