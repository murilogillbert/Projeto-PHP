let todasTransacoes = [];
let transacaoSelecionadaParaExcluir = null;

// =============================
// CARREGAMENTO INICIAL
// =============================
document.addEventListener("DOMContentLoaded", () => {
    refreshData();
});

// =============================
// BUSCA DADOS DA API
// =============================
function refreshData() {
    fetch("../../../back/api/finance.php")
        .then(res => res.json())
        .then(data => {
            todasTransacoes = data.transacoes;
            atualizarResumo(data.resumo);
            renderizarTabela(todasTransacoes);
            atualizarUltimaAtualizacao();
        })
        .catch(err => console.error("Erro ao carregar dados:", err));
}

// =============================
// ATUALIZA RESUMO
// =============================
function atualizarResumo(resumo) {
    document.getElementById("balance-amount").innerText = formatarMoeda(resumo.saldo);
    document.getElementById("credit-amount").innerText = formatarMoeda(resumo.total_creditos);
    document.getElementById("debit-amount").innerText = formatarMoeda(resumo.total_debitos);
    document.getElementById("transaction-count").innerText = resumo.quantidade;
}

// =============================
// RENDERIZA TABELA
// =============================
function renderizarTabela(lista) {
    const tbody = document.getElementById("transactions-body");
    tbody.innerHTML = "";

    if (lista.length === 0) {
        tbody.innerHTML = `
            <tr class="empty-row">
                <td colspan="7">Nenhuma transação encontrada.</td>
            </tr>
        `;
        return;
    }

    let totalCreditos = 0;
    let totalDebitos = 0;

    lista.forEach(t => {
        if (t.tipo_transacao === "credito") totalCreditos += parseFloat(t.valor);
        if (t.tipo_transacao === "debito") totalDebitos += parseFloat(t.valor);

        const tr = document.createElement("tr");
        tr.innerHTML = `
            <td>${t.data_transacao}</td>
            <td>${t.descricao}</td>
            <td>${t.nome_categoria ?? "-"}</td>
            <td>${t.tipo_transacao}</td>
            <td>${formatarMoeda(t.valor)}</td>
            <td>${t.status_transacao}</td>
            <td>
                <button onclick="confirmarExclusao(${t.id_transacao})">Excluir</button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById("table-total-credits").innerHTML = `<strong>${formatarMoeda(totalCreditos)}</strong>`;
    document.getElementById("table-total-debits").innerHTML = `<strong>${formatarMoeda(totalDebitos)}</strong>`;
}

// =============================
// FILTROS
// =============================
function filterTransactions() {
    const tipo = document.getElementById("filter-type").value;

    let filtrado = todasTransacoes;

    if (tipo !== "all") {
        filtrado = todasTransacoes.filter(t => t.tipo_transacao === tipo);
    }

    renderizarTabela(filtrado);
}

function filterByPeriod() {
    const periodo = document.getElementById("filter-period").value;
    const hoje = new Date();

    let filtrado = todasTransacoes;

    if (periodo === "today") {
        const hojeStr = hoje.toISOString().slice(0, 10);
        filtrado = filtrado.filter(t => t.data_transacao === hojeStr);
    }

    if (periodo === "week") {
        filtrado = filtrado.filter(t => {
            const data = new Date(t.data_transacao);
            const diff = (hoje - data) / (1000 * 60 * 60 * 24);
            return diff <= 7;
        });
    }

    if (periodo === "month") {
        const mes = hoje.getMonth();
        const ano = hoje.getFullYear();

        filtrado = filtrado.filter(t => {
            const d = new Date(t.data_transacao);
            return d.getMonth() === mes && d.getFullYear() === ano;
        });
    }

    renderizarTabela(filtrado);
}

function searchTransactions() {
    const busca = document.getElementById("search-input").value.toLowerCase();
    const filtrado = todasTransacoes.filter(t =>
        t.descricao.toLowerCase().includes(busca)
    );
    renderizarTabela(filtrado);
}

// MODAIS
function openTransactionModal() {
    document.getElementById("transaction-modal").style.display = "block";
}

function closeTransactionModal() {
    document.getElementById("transaction-modal").style.display = "none";
}

function confirmarExclusao(id) {
    transacaoSelecionadaParaExcluir = id;
    document.getElementById("confirm-modal").style.display = "block";
}

function closeConfirmModal() {
    document.getElementById("confirm-modal").style.display = "none";
}

// Excluir Transação
function deleteTransaction() {
  if (!transacaoSelecionadaParaExcluir) {
    alert('ID inválido para exclusão.');
    return;
  }

  const url = "/../../back/api/finance.php?action=delete"; // use a rota que funcionou para você

  // desabilita botão de confirmar para evitar double-click (se existir)
  const btnConfirm = document.getElementById('btn-confirm-delete');
  if (btnConfirm) btnConfirm.disabled = true;

  fetch(url, {
    method: "POST",
    headers: { "Content-Type": "application/json", "Accept": "application/json" },
    body: JSON.stringify({ id_transacao: Number(transacaoSelecionadaParaExcluir) })
  })
  .then(async (res) => {
    const text = await res.text();
    let data = null;
    try { data = text ? JSON.parse(text) : null; } catch (err) { /* texto não-JSON */ }

    if (!res.ok) {
      // mostrar mensagem detalhada de erro (JSON.message ou texto HTML)
      const msg = data && (data.message || data.error) ? (data.message || data.error) : text;
      throw new Error(`Erro ${res.status}: ${msg}`);
    }

    if (!data) throw new Error('Resposta inválida do servidor (não foi retornado JSON).');
    if (!data.success) {
      throw new Error(data.message || 'Erro ao excluir transação.');
    }

    // sucesso
    closeConfirmModal && closeConfirmModal();
    // limpar seleção
    transacaoSelecionadaParaExcluir = null;
    refreshData && refreshData();
  })
  .catch(err => {
    console.error('Erro ao excluir transação:', err);
    alert('Erro ao excluir transação: ' + (err.message || err));
  })
  .finally(() => {
    if (btnConfirm) btnConfirm.disabled = false;
  });
}

// Salvar Transação 
function saveTransaction(e) {
    e.preventDefault();

    const payload = {
        descricao: document.getElementById("trans-description").value.trim(),
        valor: parseFloat(document.getElementById("trans-amount").value),
        tipo_transacao: document.getElementById("trans-type").value,
        data_transacao: document.getElementById("trans-date").value,
        id_categoria: document.getElementById("trans-category").value || null,
        forma_pagamento: document.getElementById("trans-payment-method").value || "dinheiro",
        status_transacao: document.getElementById("trans-status").value,
        observacoes: ""
    };

    // Validação mínima client-side
    if (
        !payload.descricao ||
        !payload.valor ||
        payload.valor <= 0 ||
        !payload.tipo_transacao ||
        !payload.data_transacao
    ) {
        alert("Preencha corretamente todos os campos obrigatórios.");
        return;
    }

    fetch("/../../back/api/finance.php?action=save", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            alert("Erro ao salvar: " + data.message);
            return;
        }

        // Sucesso
        closeTransactionModal();
        document.getElementById("transaction-form").reset();
        refreshData();
    })
    .catch(err => {
        console.error("Erro ao salvar transação:", err);
        alert("Erro ao salvar transação.");
    });
}


function togglePaymentFields() {}

// =============================
// UTILITÁRIOS
// =============================
function formatarMoeda(valor) {
    return Number(valor).toLocaleString("pt-BR", {
        style: "currency",
        currency: "BRL"
    });
}

function atualizarUltimaAtualizacao() {
    const agora = new Date();
    document.getElementById("update-time").innerText =
        agora.toLocaleDateString() + " " + agora.toLocaleTimeString();
}

function exportToExcel() {
    alert("Exportação será implementada depois.");
}
