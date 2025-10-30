// lances.js corrigido
document.addEventListener('DOMContentLoaded', function() {
    const btnLance = document.getElementById('btn_lance');
    const btnPular = document.getElementById('btn_pular');
    const valorLance = document.getElementById('valor_lance');
    const sugestaoLance = document.getElementById('sugestao_lance');
    const listaLances = document.getElementById('lista_lances');
    const rodadaDiv = document.getElementById('rodada');
    const mensagemDiv = document.getElementById('mensagem');
    const timerDiv = document.getElementById('timer');

    const leilaoId = document.getElementById('leilao_id').value;
    const jogadorId = document.getElementById('jogador_id').value;

    let tempoRestante = 30;
    let intervaloTempo;

    async function carregarStatus() {
        const resposta = await fetch('status_leilao.php?leilao_id=' + leilaoId);
        const status = await resposta.json();

        rodadaDiv.innerText = `Rodada: ${status.rodada_atual}/3`;

        listaLances.innerHTML = '';
        status.lances.forEach(lance => {
            const li = document.createElement('li');
            li.innerText = `${lance.nickname} - R$ ${lance.valor.toLocaleString('pt-BR')}`;
            listaLances.appendChild(li);
        });

        if (status.ultimo_lance) {
            sugestaoLance.innerText = `Sugestão: R$ ${(status.ultimo_lance + 1000).toLocaleString('pt-BR')}`;
        } else {
            sugestaoLance.innerText = `Sugestão: R$ ${(status.lance_minimo).toLocaleString('pt-BR')}`;
        }

        if (status.vencedor) {
            clearInterval(intervaloTempo);
            mensagemDiv.innerText = `Leilão encerrado! Vencedor: ${status.vencedor.nickname} por R$ ${status.vencedor.valor.toLocaleString('pt-BR')}`;
            btnLance.disabled = true;
            btnPular.disabled = true;
            valorLance.disabled = true;
            return;
        }

        if (parseInt(status.vez_jogador_id) === parseInt(jogadorId)) {
            btnLance.disabled = false;
            btnPular.disabled = false;
            valorLance.disabled = false;
            iniciarTimer();
        } else {
            btnLance.disabled = true;
            btnPular.disabled = true;
            valorLance.disabled = true;
            clearInterval(intervaloTempo);
            timerDiv.innerText = 'Aguardando outros jogadores...';
        }
    }

    function iniciarTimer() {
        clearInterval(intervaloTempo);
        tempoRestante = 30;
        timerDiv.innerText = `Tempo restante: ${tempoRestante}s`;

        intervaloTempo = setInterval(() => {
            tempoRestante--;
            timerDiv.innerText = `Tempo restante: ${tempoRestante}s`;

            if (tempoRestante <= 0) {
                clearInterval(intervaloTempo);
                pularVez();
            }
        }, 1000);
    }

    btnLance.addEventListener('click', async () => {
        clearInterval(intervaloTempo);

        const valor = parseInt(valorLance.value);
        if (!valor || valor <= 0) {
            alert('Digite um valor válido para o lance.');
            carregarStatus();
            return;
        }

        await fetch('dar_lance.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `leilao_id=${leilaoId}&jogador_id=${jogadorId}&valor=${valor}`
        });

        valorLance.value = '';
        await carregarStatus();
    });

    btnPular.addEventListener('click', async () => {
        clearInterval(intervaloTempo);
        await pularVez();
    });

    async function pularVez() {
        await fetch('pular_lance.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `leilao_id=${leilaoId}&jogador_id=${jogadorId}`
        });

        await carregarStatus();
    }

    carregarStatus();
    setInterval(carregarStatus, 5000);
});