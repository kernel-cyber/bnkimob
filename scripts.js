let valorAtual = '';
let notificacoesExibidas = new Set();
let notificacoesPendentes = [];
let exibindoModal = false;

function digitar(numero) {
    valorAtual += numero.replace(',', '.');
    atualizarDisplay();
}

function usarM() {
    let valor = parseFloat(valorAtual);
    if (!isNaN(valor)) {
        valorAtual = (valor * 1000000).toString();
        atualizarDisplay();
    }
}

function usarK() {
    let valor = parseFloat(valorAtual);
    if (!isNaN(valor)) {
        valorAtual = (valor * 1000).toString();
        atualizarDisplay();
    }
}

function extrato() {
    window.location.replace("extrato.php");
}

function adicionar2M() {
    const formData = new FormData();
    formData.append('adicionar_2m_usuario_atual', 'true');
    formData.append('ajax', 'true');

    fetch('banco.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            document.getElementById('saldoAtual').textContent = 'R$ ' + data.saldoAtual;
            exibirNotificacao(data.mensagem, data.status, true);
            limparValoresInseridos();
            verificarSaldoOculto();
            if (data.status === 'success') {
                verificarSaldo(data.saldoAtual);
            }
        })
        .catch(error => console.error('Erro ao adicionar 2M ao usuário atual:', error));
}

function apagar() {
    valorAtual = valorAtual.slice(0, -1);
    atualizarDisplay();
}

function voltarDashboard() {
    window.location.href = 'dashboard.php';
}

function atualizarDisplay() {
    let inputValor = document.getElementById('valorTransacao');
    inputValor.value = formatarMoeda(valorAtual);
    verificarSaldoOculto();
}

function formatarMoeda(valor) {
    if (!valor) return 'R$ 0';
    let numero = parseFloat(valor.replace(',', '.'));
    if (isNaN(numero)) return 'R$ 0';
    return 'R$ ' + numero.toLocaleString('pt-BR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 3
    });
}

function mostrarOpcoesBanco() {
    const destinatario = document.getElementById('destinatario').value;
    const opcoesBanco = document.getElementById('opcoesBanco');
    const pagarOption = document.querySelector('input[name="tipoOperacao"][value="pagar"]');
    if (destinatario == 0) {
        opcoesBanco.style.display = 'block';
        pagarOption.checked = true;
    } else {
        opcoesBanco.style.display = 'none';
    }
}

async function marcarNotificacaoComoVisualizada(notificacao_id, jogador_id) {
    try {
        console.log("[DEBUG] Marcando notificação como visualizada: notificacao_id:", notificacao_id, "jogador_id:", jogador_id);
        const resposta = await fetch('marcar_notificacao_visualizada.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `notificacao_id=${notificacao_id}&jogador_id=${jogador_id}`
        });
        const resultado = await resposta.json();
        console.log("[DEBUG] Resposta da marcação:", resultado);
        if (resultado.status === 'sucesso') {
            console.log("[DEBUG] Notificação marcada como visualizada com sucesso:", notificacao_id);
            return true;
        } else {
            console.error("[ERROR] Falha ao marcar notificação como visualizada:", resultado.mensagem);
            return false;
        }
    } catch (error) {
        console.error("[ERROR] Erro ao marcar notificação como visualizada:", error);
        return false;
    }
}

async function confirmarParticipacao(leilao_id, jogador_id) {
    try {
        console.log("[DEBUG] Confirmando participação: leilao_id:", leilao_id, "jogador_id:", jogador_id);
        const resposta = await fetch('confirmar_participacao.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `leilao_id=${leilao_id}&jogador_id=${jogador_id}&confirmou=1`
        });
        const resultado = await resposta.json();
        console.log("[DEBUG] Resposta da confirmação:", resultado);
        return resultado.status === 'sucesso';
    } catch (error) {
        console.error("[ERROR] Erro ao confirmar participação:", error);
        return false;
    }
}

function exibirNotificacao(mensagem, status, tocarSom = true) {
    console.log("[DEBUG] Exibindo notificação: mensagem:", mensagem, "status:", status);
    const notificacao = document.getElementById('notificacao');
    if (!notificacao) {
        console.error("[ERROR] Elemento de notificação não encontrado");
        return;
    }
    notificacao.textContent = mensagem;
    notificacao.style.display = 'block';

    if (status === 'error' || status === 'alert') {
        notificacao.className = 'notificacao error';
    } else if (status === 'success' || status === 'transaction') {
        notificacao.className = 'notificacao success';
    } else if (status === 'notification' || status === 'join') {
        notificacao.className = 'notificacao notification';
    } else if (status === 'leilao') {
        notificacao.className = 'notificacao leilao';
    } else if (status === 'rico') {
        notificacao.className = 'notificacao rico';
    } else {
        notificacao.className = 'notificacao success';
    }

    if (tocarSom) {
        tocarSomNotificacao(status, mensagem);
    }

    setTimeout(() => {
        notificacao.style.display = 'none';
    }, 10000);
}

async function exibirProximaNotificacao() {
    if (exibindoModal || notificacoesPendentes.length === 0) {
        console.log("[DEBUG] Não há notificações pendentes ou modal já está sendo exibido. notificacoesPendentes:", notificacoesPendentes.length, "exibindoModal:", exibindoModal);
        return;
    }

    const notificacao = notificacoesPendentes.shift();
    const { mensagem, tipo, leilao_id, notificacao_id } = notificacao;
    console.log("[DEBUG] Processando notificação: notificacao_id:", notificacao_id, "tipo:", tipo, "mensagem:", mensagem);

    notificacoesExibidas.add(notificacao_id);
    console.log("[DEBUG] Notificação adicionada a notificacoesExibidas:", notificacao_id);

    if (tipo === 'leilao') {
        exibindoModal = true;
        console.log("[DEBUG] Exibindo modal para leilao_id:", leilao_id, "notificacao_id:", notificacao_id);

        const modal = document.getElementById('leilaoModal');
        const mensagemElement = document.getElementById('leilaoMensagem');
        if (!modal || !mensagemElement) {
            console.error("[ERROR] Elementos do modal não encontrados");
            exibindoModal = false;
            await exibirProximaNotificacao();
            return;
        }

        mensagemElement.textContent = mensagem;
        modal.style.display = 'flex';
        tocarSomNotificacao(tipo, mensagem);

        document.getElementById('btnDarLance').onclick = async () => {
    console.log("[DEBUG] Clicou em Dar Lance, confirmando participação...");
    const confirmado = await confirmarParticipacao(leilao_id, jogador_id);
    const marcada = await marcarNotificacaoComoVisualizada(notificacao_id, jogador_id);
    modal.style.display = 'none';
    exibindoModal = false;
    if (confirmado) {
        console.log("[DEBUG] Participação confirmada, redirecionando para lances.php");
        setTimeout(() => {
            window.location.href = `lances.php?leilao_id=${leilao_id}`;
        }, 500); // Pequeno atraso para garantir a atualização
    } else {
        console.error("[ERROR] Falha ao confirmar participação");
        alert("Erro ao confirmar participação. Tente novamente.");
        await exibirProximaNotificacao();
    }
};

        document.getElementById('btnAcompanhar').onclick = async () => {
            console.log("[DEBUG] Clicou em Acompanhar, confirmando participação...");
            await confirmarParticipacao(leilao_id, jogador_id);
            const marcada = await marcarNotificacaoComoVisualizada(notificacao_id, jogador_id);
            modal.style.display = 'none';
            exibindoModal = false;
            console.log("[DEBUG] Redirecionando para acompanhar_leilao.php");
            window.location.href = `acompanhar_leilao.php?leilao_id=${leilao_id}`;
        };

        document.getElementById('btnCancelar').onclick = async () => {
            console.log("[DEBUG] Clicou em Cancelar, fechando modal");
            const marcada = await marcarNotificacaoComoVisualizada(notificacao_id, jogador_id);
            modal.style.display = 'none';
            exibindoModal = false;
            await exibirProximaNotificacao();
        };
    } else {
        exibirNotificacao(mensagem, tipo);
        const marcada = await marcarNotificacaoComoVisualizada(notificacao_id, jogador_id);
        await exibirProximaNotificacao();
    }
}

async function verificarNotificacoes() {
    try {
        console.log("[DEBUG] Iniciando verificação de notificações...");
        const resposta = await fetch('verificar_notificacoes.php', {
            method: 'GET',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin'
        });

        if (!resposta.ok) {
            console.error("[ERROR] Erro HTTP ao verificar notificações:", resposta.status, await resposta.text());
            setTimeout(verificarNotificacoes, 3000);
            return;
        }

        const resultado = await resposta.json();
        console.log("[DEBUG] Resposta do servidor (notificações):", JSON.stringify(resultado));

        if (resultado.status === 'existe') {
            let novasNotificacoes = 0;
            resultado.notificacoes.forEach(notificacao => {
                const notificacaoId = notificacao.notificacao_id;
                if (!notificacoesExibidas.has(notificacaoId)) {
                    notificacoesPendentes.push(notificacao);
                    novasNotificacoes++;
                    console.log("[DEBUG] Notificação adicionada à fila: notificacao_id:", notificacaoId, "tipo:", notificacao.tipo);
                } else {
                    console.log("[DEBUG] Notificação já exibida, ignorando: notificacao_id:", notificacaoId);
                }
            });
            console.log("[DEBUG] Total de novas notificações adicionadas à fila:", novasNotificacoes);
            await exibirProximaNotificacao();
        } else {
            console.log("[DEBUG] Nenhuma notificação encontrada");
        }
    } catch (error) {
        console.error("[ERROR] Erro ao verificar notificações:", error);
    }
    setTimeout(verificarNotificacoes, 3000);
}

function tocarSomNotificacao(status, mensagem) {
    let audio;
    if (mensagem.includes('para você')) {
        audio = new Audio('sounds/transaction.mp3');
    } else if (status === 'error' || status === 'alert') {
        audio = new Audio('sounds/error.mp3');
    } else if (status === 'warning') {
        audio = new Audio('sounds/exit.mp3');
    } else if (status === 'join') {
        audio = new Audio('sounds/join.mp3');
    } else if (status === 'rico') {
        audio = new Audio('sounds/rico.mp3');
    } else if (status === 'leilao') {
        audio = new Audio('sounds/notification.mp3'); // Use um som existente ou adicione sounds/leilao.mp3
    } else {
        audio = new Audio('sounds/notification.mp3');
    }
    audio.play();
}

function limparValoresInseridos() {
    valorAtual = '';
    atualizarDisplay();
}

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('transacaoForm');
    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const formData = new FormData(form);
            formData.append('ajax', 'true');
            fetch('banco.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    document.getElementById('saldoAtual').textContent = 'R$ ' + data.saldoAtual;
                    exibirNotificacao(data.mensagem, data.status, true);
                    limparValoresInseridos();
                    verificarSaldoOculto();
                    verificarSaldo(data.saldoAtual);
                })
                .catch(error => console.error('Erro ao realizar transação:', error));
        });
    }

    const saldo = document.getElementById('saldoAtual');
    const icon = document.getElementById('toggleVisibility');
    const saldoToggleState = localStorage.getItem('saldoToggle');
    const valorReal = localStorage.getItem('saldoReal');

    if (saldoToggleState === 'hidden' && valorReal) {
        saldo.textContent = valorReal.replace(/\d/g, '*');
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else if (valorReal) {
        saldo.textContent = valorReal;
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }

    console.log("[DEBUG] Documento carregado, iniciando verificação de notificações");
    verificarNotificacoes();
});

function toggleSaldo() {
    const saldo = document.getElementById('saldoAtual');
    const icon = document.getElementById('toggleVisibility');
    if (icon.classList.contains('fa-eye')) {
        localStorage.setItem('saldoReal', saldo.textContent);
        saldo.textContent = saldo.textContent.replace(/\d/g, '*');
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
        localStorage.setItem('saldoToggle', 'hidden');
    } else {
        saldo.textContent = localStorage.getItem('saldoReal');
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
        localStorage.setItem('saldoToggle', 'visible');
    }
}

function verificarSaldoOculto() {
    const saldo = document.getElementById('saldoAtual');
    const icon = document.getElementById('toggleVisibility');
    if (icon.classList.contains('fa-eye-slash')) {
        saldo.setAttribute('data-valor-real', saldo.textContent);
        saldo.textContent = saldo.textContent.replace(/\d/g, '*');
    }
    localStorage.setItem('saldoReal', saldo.getAttribute('data-valor-real') || saldo.textContent);
}

function verificarSaldo(saldo) {
    let valorSaldo = parseFloat(saldo.replace(/[^0-9,-]+/g, '').replace(',', '.'));
    fetch('notificar_saldo.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ saldo: valorSaldo })
    })
        .then(response => response.json())
        .catch(error => console.error('Erro ao verificar saldo:', error));
    localStorage.setItem('saldoReal', 'R$ ' + valorSaldo.toLocaleString('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 0 }));
}

function verificarJogadores() {
    fetch('verificar_jogadores.php')
        .then(response => response.json())
        .then(data => {
            if (data.shouldRefresh) {
                setTimeout(() => {
                    window.location.reload();
                }, 7000);
            } else {
                setTimeout(verificarJogadores, 1000);
            }
        })
        .catch(error => console.error('Erro ao verificar jogadores:', error));
}

function verificarReset() {
    fetch('verificar_reset.php')
        .then(response => response.json())
        .then(data => {
            if (data.gameReset === 1) {
                const valorSaldo = 15000000;
                localStorage.setItem('saldoReal', 'R$ ' + valorSaldo.toLocaleString('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 0 }));
                window.location.href = 'dashboard.php';
            } else {
                setTimeout(verificarReset, 1000);
            }
        })
        .catch(error => console.error('Erro ao verificar reset do jogo:', error));
}

verificarJogadores();
verificarReset();