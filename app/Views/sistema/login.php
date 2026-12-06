<!DOCTYPE html>
<html>
<head>
	<title><?= $e($configSistema['nome_sistema'] ?? 'Delivery Interativo') ?></title>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<!-- Mobile Metas -->
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
	<link rel="shortcut icon" href="<?= $e($asset('img/' . ($configSistema['favicon_sistema'] ?? 'favicon.png'))) ?>" type="image/x-icon">

	<!-- CSS only -->
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-0evHe/X+R7YkIZDRvuzKMRqM+OrBnVFBL6DOitfPri4tjfHxaWutUpFmBp4vmVor" crossorigin="anonymous">

	<!-- JavaScript Bundle with Popper -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/js/bootstrap.bundle.min.js" integrity="sha384-pprn3073KE6tl6bjs2QrFaJGz5/SUsLqktiwsUTF55Jfv3qYSDhgCecCxMW52nD2" crossorigin="anonymous"></script>

	<link rel="stylesheet" type="text/css" href="<?= $e($asset('css/login.css')) ?>">

</head>
<body>
	<div class="container mt-5">
		<div class="row d-flex justify-content-center">
			<div class="col-md-4">
				<div class="card px-5 py-5" id="form1">
					<div class="form-data" v-if="!submitted">
						<div class="logo">
							<img src="<?= $e($asset('img/' . ($configSistema['logo_sistema'] ?? 'logo.png'))) ?>" width="100px">
						</div>
						<form method="POST" action="<?= $e($url('sistema/autenticar')) ?>">
							<div class="forms-inputs mb-4 "> <span>Email ou CPF</span>
								<input autocomplete="off" type="text" v-model="email" v-bind:class="{'form-control':true, 'is-invalid' : !validEmail(email) && emailBlured}" v-on:blur="emailBlured = true" class="form-control" name="email" required>
							</div>
							<div class="forms-inputs mb-4 "> <span>Senha</span>
								<input autocomplete="off" type="password" v-model="password" v-bind:class="{'form-control':true, 'is-invalid' : !validPassword(password) && passwordBlured}" v-on:blur="passwordBlured = true" class="form-control" name="senha" required>

							</div>
							<div class="mb-3">
								<button type="submit" class="btn btn-dark w-100">Login</button>
							</div>


							<div class="mb-3" align="center">
								<a href="" class="link-rec" data-bs-toggle="modal" data-bs-target="#modal-rec">Recuperar Senha</a>
							</div>



						</form>
					</div>
					<div class="success-data" v-else>

					</div>
				</div>
			</div>
		</div>
	</div>

<!-- Modal -->
<div class="modal fade" id="modal-rec" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel">Recuperar Senha</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
      	<form id="form-rec">
        <div class="row">
        	<div class="col-8">
        		<input type="email" name="email-rec" id="email-recuperar" class="form-control" placeholder="Digite seu Email" required>
        	</div>
        	<div class="col-4">
        		 <button type="submit" class="btn btn-primary" style="height:40px">Recuperar</button>
        	</div>

        </div>
        <br>
        	<small><div id="mensagem-recuperar"></div></small>
    	</form>
      </div>

    </div>
  </div>
</div>

<script src="//cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>

<script type="text/javascript">
	$("#form-rec").submit(function (event) {

		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: "<?= $e($url('sistema/recuperar-senha')) ?>",
			type: 'POST',
			data: formData,

			success: function (mensagem) {
				$('#mensagem-recuperar').text('');
				$('#mensagem-recuperar').removeClass();
				if (mensagem.trim() == "Recuperado com Sucesso") {
					$('#email-recuperar').val('');
					$('#mensagem-recuperar').addClass('text-success');
					$('#mensagem-recuperar').text('Se o email estiver cadastrado, enviamos um link de redefinição.');

				} else {

					$('#mensagem-recuperar').addClass('text-danger');
					$('#mensagem-recuperar').text(mensagem);
				}


			},

			cache: false,
			contentType: false,
			processData: false,

		});

	});
</script>

</body>
</html>
