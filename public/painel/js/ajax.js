$(document).ready(function () {
  listar();
});

function painelEndpoint(acao) {
  var base =
    typeof basePainelUrl !== "undefined" && basePainelUrl ? basePainelUrl : "";
  return base + "/" + pag + "/" + acao;
}

function listar() {
  $.ajax({
    url: painelEndpoint("listar"),
    method: "POST",
    data: $("#form").serialize(),
    dataType: "html",

    success: function (result) {
      $("#listar").html(result);
      $("#mensagem-excluir").text("");
    },
  });
}

function inserir() {
  $("#mensagem").text("");
  $("#titulo_inserir").text("Inserir Registro");
  $("#modalForm").modal("show");
  if (typeof limparCampos === "function") {
    limparCampos();
  }
}

$("#form").submit(function (event) {
  event.preventDefault();
  var formData = new FormData(this);

  $.ajax({
    url: painelEndpoint("salvar"),
    type: "POST",
    data: formData,

    success: function (mensagem) {
      $("#mensagem").text("");
      $("#mensagem").removeClass();
      if (mensagem.trim() == "Salvo com Sucesso") {
        $("#btn-fechar").click();
        listar();
      } else {
        $("#mensagem").addClass("text-danger");
        $("#mensagem").text(mensagem);
      }
    },

    cache: false,
    contentType: false,
    processData: false,
  });
});

function excluir(id) {
  $.ajax({
    url: painelEndpoint("excluir"),
    method: "POST",
    data: { id: id },
    dataType: "text",

    success: function (mensagem) {
      if (mensagem.trim() == "Excluído com Sucesso") {
        listar();
      } else {
        $("#mensagem-excluir").addClass("text-danger");
        $("#mensagem-excluir").text(mensagem);
      }
    },
  });
}

function ativar(id, acao) {
  $.ajax({
    url: painelEndpoint("mudar-status"),
    method: "POST",
    data: { id: id, acao: acao },
    dataType: "text",

    success: function (mensagem) {
      if (mensagem.trim() == "Alterado com Sucesso") {
        listar();
      } else {
        $("#mensagem-excluir").addClass("text-danger");
        $("#mensagem-excluir").text(mensagem);
      }
    },
  });
}
