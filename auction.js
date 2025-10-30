document.getElementById('iniciarLeilaoForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);

    fetch('leilao_scripts.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        document.getElementById('mensagem').innerHTML = data;
        location.reload();
    });
});

document.getElementById('fazerLanceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);

    fetch('leilao_scripts.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        document.getElementById('mensagem').innerHTML = data;
        location.reload();
    });
});

document.getElementById('encerrarLeilaoForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);

    fetch('leilao_scripts.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        document.getElementById('mensagem').innerHTML = data;
        location.reload();
    });
});
