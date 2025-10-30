document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formLeilao');
    const mensagem = document.getElementById('mensagem');
    const lanceMinimoInput = document.getElementById('lance_minimo');

    if (!form || !mensagem || !lanceMinimoInput) {
        console.error("[ERROR] Elementos do formulário não encontrados:", { form, mensagem, lanceMinimoInput });
        return;
    }

    lanceMinimoInput.addEventListener('input', formatarMoeda);

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const propriedade = document.getElementById('propriedade').value;
        const rawValor = lanceMinimoInput.value.replace(/[^\d]/g, '');
        const lance_minimo = parseInt(rawValor) || 0;
        const jogadorIdInput = document.getElementById('jogador_id');
        const jogador_id = jogadorIdInput ? jogadorIdInput.value : null;

        console.log("[DEBUG] Valor de jogador_id obtido do formulário:", jogador_id);

        // Validações
        if (!propriedade) {
            mensagem.innerText = 'Selecione uma propriedade';
            mensagem.style.color = 'red';
            return;
        }

        if (lance_minimo < 10000) {
            mensagem.innerText = 'O lance mínimo deve ser de no mínimo R$ 10.000';
            mensagem.style.color = 'red';
            return;
        }

        if (lance_minimo > 99999999) {
            mensagem.innerText = 'O lance mínimo excede o limite permitido';
            mensagem.style.color = 'red';
            return;
        }

        if (!jogador_id) {
            mensagem.innerText = 'Erro: ID do jogador não encontrado. Faça login novamente.';
            mensagem.style.color = 'red';
            console.error("[ERROR] jogador_id não encontrado");
            return;
        }

        try {
            console.log("[DEBUG] Enviando requisição para iniciar_leilao.php:", { propriedade, lance_minimo, jogador_id });
            const resposta = await fetch('iniciar_leilao.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `propriedade=${encodeURIComponent(propriedade)}&lance_minimo=${encodeURIComponent(lance_minimo)}&jogador_id=${encodeURIComponent(jogador_id)}`
            });

            const text = await resposta.text();
            console.log("[DEBUG] Resposta bruta de iniciar_leilao.php:", text);

            let resultado;
            try {
                resultado = JSON.parse(text);
            } catch (e) {
                console.error("[ERROR] Erro ao parsear JSON:", e);
                console.error("[ERROR] Resposta bruta:", text);
                mensagem.innerText = 'Erro ao iniciar leilão: Resposta inválida do servidor.';
                mensagem.style.color = 'red';
                return;
            }

            if (!resposta.ok) {
                throw new Error(`Erro HTTP ${resposta.status}: ${resultado.mensagem || text}`);
            }

            mensagem.innerText = resultado.mensagem;
            mensagem.style.color = resultado.status === 'sucesso' ? 'green' : 'red';

            if (resultado.status === 'sucesso') {
                console.log("[DEBUG] Leilão iniciado com sucesso:", resultado);
                setTimeout(() => {
                    window.location.href = `aguardando_leilao.php?leilao_id=${resultado.leilao_id}`;
                }, 1000);
            } else {
                console.error("[ERROR] Erro ao iniciar leilão:", resultado.mensagem);
            }
        } catch (error) {
            console.error("[ERROR] Erro na requisição:", error);
            mensagem.innerText = `Erro ao iniciar leilão: ${error.message}`;
            mensagem.style.color = 'red';
        }
    });

    function formatarMoeda(e) {
        let valor = e.target.value.replace(/[^\d]/g, '');
        if (valor) {
            valor = parseInt(valor).toLocaleString('pt-BR');
            e.target.value = 'R$ ' + valor;
        } else {
            e.target.value = '';
        }
    }
});