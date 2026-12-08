
document.addEventListener("DOMContentLoaded", async () => {
    const params = new URLSearchParams(window.location.search);

    const doacaoId = params.get("doacao_id");
    const projetoId = params.get("projeto_id");

    const campoProjeto = document.querySelector('[data-campo="projeto"]');
    const campoValor = document.querySelector('[data-campo="valor"]');
    const campoData = document.querySelector('[data-campo="data"]');
    const campoVencimento = document.querySelector('[data-campo="vencimento"]');
    const campoApoiador = document.querySelector('[data-campo="apoiador"]');

    const imagemProjeto = document.querySelector("[data-imagem]");

    function preencher(campo, valor) {
        if (campo) campo.textContent = valor ?? "—";
    }

    function formatarValor(valor) {
        const numero = Number(valor);

        if (!Number.isFinite(numero)) return "—";

        return numero.toLocaleString("pt-BR", {
            style: "currency",
            currency: "BRL"
        });
    }

    function formatarData(data) {
        if (!data) return "—";

        const match = String(data).match(/^(\d{4})-(\d{2})-(\d{2})/);

        if (match) {
            return `${match[3]}/${match[2]}/${match[1]}`;
        }

        const d = new Date(data);

        if (Number.isNaN(d.getTime())) return "—";

        return d.toLocaleDateString("pt-BR");
    }

    function calcularVencimento(data) {
        const vencimento = data
            ? new Date(String(data).replace(" ", "T"))
            : new Date();

        if (Number.isNaN(vencimento.getTime())) {
            return "—";
        }

        vencimento.setDate(vencimento.getDate() + 3);

        return vencimento.toLocaleDateString("pt-BR");
    }

    // ==========================================
    // CARREGAR IMAGEM E NOME DO PROJETO
    // ==========================================

    async function carregarProjeto() {
        if (!projetoId) return;

        try {
            const resposta = await fetch(
                `buscar_projeto.php?id=${encodeURIComponent(projetoId)}`,
                {
                    method: "GET",
                    credentials: "same-origin",
                    cache: "no-store"
                }
            );

            const resultado = await resposta.json();

            if (!resposta.ok || !resultado.sucesso) {
                throw new Error(resultado.erro || "Erro ao buscar projeto.");
            }

            const projeto = resultado.projeto;

            preencher(campoProjeto, projeto.titulo || "Projeto Elo");

            const caminhoImagem = projeto.img || projeto.imagem || "";

            if (imagemProjeto && caminhoImagem) {
                imagemProjeto.src = new URL(
                    caminhoImagem,
                    window.location.href
                ).href;

                imagemProjeto.alt = projeto.titulo || "Imagem do projeto";

                imagemProjeto.style.display = "block";

                imagemProjeto.onerror = () => {
                    imagemProjeto.style.display = "none";
                    console.error("Não foi possível carregar a imagem:", caminhoImagem);
                };
            }

        } catch (erro) {
            console.error("Erro ao carregar projeto:", erro);
        }
    }

    // ==========================================
    // CARREGAR DADOS DA DOAÇÃO
    // ==========================================

    async function carregarDoacao() {
        if (!doacaoId) {
            preencher(campoValor, "—");
            preencher(campoData, "—");
            preencher(campoVencimento, "—");
            preencher(campoApoiador, "—");
            console.error("ID da doação não encontrado na URL.");
            return;
        }

        try {
            const resposta = await fetch(
                `buscar_dados_doacao.php?doacao_id=${encodeURIComponent(doacaoId)}`,
                {
                    method: "GET",
                    credentials: "same-origin",
                    cache: "no-store",
                    headers: {
                        Accept: "application/json"
                    }
                }
            );

            const resultado = await resposta.json();

            if (!resposta.ok || !resultado.sucesso) {
                throw new Error(
                    resultado.mensagem ||
                    resultado.erro ||
                    "Não foi possível carregar a doação."
                );
            }

            const doacao = resultado.doacao;

            if (!doacao) {
                throw new Error("Doação não encontrada.");
            }

            // Nome do projeto
            preencher(
                campoProjeto,
                doacao.projeto_titulo || doacao.titulo_projeto || "Projeto Elo"
            );

            // Valor
            preencher(campoValor, formatarValor(doacao.valor));

            // Data
            const dataDoacao = doacao.data_doacao || doacao.criado_em;

            preencher(campoData, formatarData(dataDoacao));

            // Vencimento
            preencher(
                campoVencimento,
                doacao.vencimento
                    ? formatarData(doacao.vencimento)
                    : calcularVencimento(dataDoacao)
            );

            // Nome da apoiadora
            preencher(
                campoApoiador,
                doacao.apoiador ||
                doacao.apoiador_nome ||
                doacao.nome_usuario ||
                doacao.nome ||
                "Apoiadora Elo"
            );

            // Caso o endpoint já envie a imagem
            if (imagemProjeto && (doacao.projeto_imagem || doacao.imagem)) {
                const caminho = doacao.projeto_imagem || doacao.imagem;

                imagemProjeto.src = new URL(
                    caminho,
                    window.location.href
                ).href;

                imagemProjeto.style.display = "block";
            }

            console.log("Doação carregada:", doacao);

        } catch (erro) {
            console.error("Erro ao carregar doação:", erro);
            preencher(campoValor, "—");
            preencher(campoData, "—");
            preencher(campoVencimento, "—");
            preencher(campoApoiador, "—");
        }
    }

    await carregarProjeto();
    await carregarDoacao();
});
