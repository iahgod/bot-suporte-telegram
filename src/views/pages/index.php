<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Painel de Suporte @iahgod</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    .duvida-card {
        cursor: pointer;
        transition: transform 0.1s;
    }
    .duvida-card:hover {
        transform: scale(1.01);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .mensagem {
        padding: 0.5rem 1rem;
        border-radius: 12px;
        margin-bottom: 0.5rem;
        margin-top: 0.5rem;
        max-width: 75%;
    }
    .mensagem-usuario {
        background-color: #d1e7dd;
        align-self: flex-start;
    }
    .mensagem-equipe {
        background-color: #cff4fc;
        align-self: flex-end;
    }
    .mensagens {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        margin-top: 0.5rem;
    }
    
</style>
</head>
<!-- ...mantém o head igual... -->
<body class="bg-light">

<div class="container py-4">
    <h2 class="mb-4">Painel de Suporte - @iahgod</h2>

    <div class="row">
        <!-- Lista de tópicos -->
        <div class="col-md-4 mb-3">
            <h5>Tópicos</h5>
            <button class="btn btn-success mb-2 w-100" id="novaConversa">Nova Conversa</button>
            <div class="list-group" id="listaTopicos">
                <?php foreach($threads as $thread):?>
                    <?php
                        $status = $thread['status'] ?? 'aberta';
                        $badgeClass = $status === 'encerrado' ? 'bg-secondary' : 'bg-success';
                        $statusLabel = ucfirst($status);
                    ?>
                    <div 
                        class="list-group-item duvida-card d-flex justify-content-between align-items-center <?= $status === 'encerrado' ? '' : 'active' ?>" 
                        data-thread="<?=$thread['thread_id']?>"
                    >
                        <span><?=$thread['titulo']?></span>
                        <span class="badge <?=$badgeClass?>"><?=$statusLabel?></span>
                    </div>
                <?php endforeach;?>
            </div>
        </div>


        <!-- Conversa -->
        <div class="col-md-8">
            <h5>Mensagens</h5>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span></span>
                <!-- Botão encerrar tópico (inicialmente oculto) -->
                <button class="btn btn-danger btn-sm d-none" id="encerrarTopico">Encerrar Tópico</button>
            </div>
            <div class="card" id="cardMensagem">
                <div class="card-body d-flex flex-column mensagens" id="mensagens">
                    <div class="mensagem mensagem-usuario">Selecione um tópico ao lado ⬅️.</div>
                </div>
            </div>

            <!-- Input para responder -->
            <div class="mt-3 d-flex">
                <input type="text" id="respostaInput" disabled class="form-control me-2" placeholder="Digite sua resposta...">
                <button class="btn btn-primary" disabled id="enviarResposta">Enviar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    const cards = document.querySelectorAll('.duvida-card');
    const mensagens = document.getElementById('mensagens');
    let threadAtual = 1;

    // Seleção de tópico
    cards.forEach(card => {
        card.addEventListener('click', () => {
            cards.forEach(c => c.classList.remove('active'));
            card.classList.add('active');
            threadAtual = card.dataset.thread;
            carregarMensagens(threadAtual);
        });
    });

    // Enviar com Enter
    document.getElementById('respostaInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault(); // evita quebra de linha
            document.getElementById('enviarResposta').click(); // dispara o click do botão
        }
    });


    const encerrarBtn = document.getElementById('encerrarTopico');

        // Seleção de tópico
        cards.forEach(card => {
            card.addEventListener('click', () => {
                cards.forEach(c => c.classList.remove('active'));
                card.classList.add('active');
                threadAtual = card.dataset.thread;
                carregarMensagens(threadAtual);

                // Exibir botão encerrar quando entrar em um tópico
                encerrarBtn.classList.remove('d-none');
            });
        });

        // Encerrar tópico
        encerrarBtn.addEventListener('click', () => {
            if(!threadAtual) return;

            if(confirm("Tem certeza que deseja encerrar este tópico?")) {
                $.post('<?=$base;?>/encerrar-thread', { thread: threadAtual }, function(res){
                    if(res.sucesso){
                        alert("Tópico encerrado com sucesso!");
                        // Oculta botão
                        encerrarBtn.classList.add('d-none');
                        // Limpa mensagens
                        mensagens.innerHTML = '<div class="mensagem mensagem-usuario">Selecione um tópico ao lado ⬅️.</div>';
                        threadAtual = null;
                        carregarTopicos(); // 🔹 atualiza a lista
                    } else {
                        alert("Erro ao encerrar o tópico!");
                    }
                }, 'json');
            }
        });

        // Nova conversa → botão some
        document.getElementById('novaConversa').addEventListener('click', () => {
            fetch('<?=$base;?>/verifica-threads-abertas')
                .then(res => res.json())
                .then(data => {
                    if (data.aberto) {
                        alert('Já existe uma conversa aberta. Feche antes de iniciar outra.');
                    } else {
                        mensagens.innerHTML = '';
                        threadAtual = null;
                        encerrarBtn.classList.add('d-none'); // esconder botão
                        document.getElementById('respostaInput').disabled = false;
                        document.getElementById('enviarResposta').disabled = false;
                        document.getElementById('respostaInput').focus();
                        
                    }
                });
        });



        document.getElementById('enviarResposta').addEventListener('click', () => {
        const input = document.getElementById('respostaInput');
        const texto = input.value.trim();
        if(texto !== '') {
            $.post('<?=$base;?>/enviar-nova-mensagem', {
                thread: threadAtual,
                mensagem: texto
            }, function(resposta){
                // resposta deve vir em JSON {sucesso:true, thread_id:...}
                if(resposta.sucesso){
                    // Atualiza threadAtual se for a primeira mensagem
                    if(!threadAtual && resposta.thread_id){
                        threadAtual = resposta.thread_id;
                    }
                    carregarTopicos(); // 🔹 atualiza a lista
                    const div = document.createElement('div');
                    div.className = 'mensagem mensagem-equipe';
                    div.textContent = texto;
                    mensagens.appendChild(div);
                    mensagens.scrollTop = mensagens.scrollHeight;
                } else {
                    alert('Erro ao enviar mensagem');
                }
            }, 'json');
            input.value = '';
        }
    });

    // Atualização periódica de mensagens
    function carregarMensagens(threadId){
        if(!threadId) return;
        $.get('<?=$base;?>/buscar-mensagens', {thread: threadId}, function(data){
            mensagens.innerHTML = '';

            // 🔹 se sua rota /buscar-mensagens já retornar também o status da thread, usamos aqui:
            if(data.status && data.status === 'encerrado'){
                document.getElementById('respostaInput').disabled = true;
                document.getElementById('enviarResposta').disabled = true;
                encerrarBtn.classList.add('d-none'); // não faz sentido mostrar encerrar de novo
            } else {
                document.getElementById('respostaInput').disabled = false;
                document.getElementById('enviarResposta').disabled = false;
                encerrarBtn.classList.remove('d-none');
            }

            // 🔹 mensagens vem em data.mensagens se você retornar assim
            (data.mensagens || data).forEach(msg => {
                const div = document.createElement('div');
                div.className = 'mensagem ' + (msg.tipo === 'usuario' ? 'mensagem-equipe' : 'mensagem-usuario');
                div.textContent = msg.texto;
                mensagens.appendChild(div);
            });
            mensagens.scrollTop = mensagens.scrollHeight;
        }, 'json');
    }

    // Função para recarregar os tópicos
    function carregarTopicos(){
        $.get('<?=$base;?>/listar-threads', function(data){
            const lista = document.getElementById('listaTopicos');
            lista.innerHTML = '';

            data.forEach(thread => {
                const status = thread.status || 'aberto';
                const badgeClass = status === 'encerrado' ? 'bg-secondary' : 'bg-success';
                const statusLabel = status.charAt(0).toUpperCase() + status.slice(1);

                const div = document.createElement('div');
                div.className = 'list-group-item duvida-card d-flex justify-content-between align-items-center ' 
                                + (status === 'encerrado' ? '' : 'active');
                div.dataset.thread = thread.thread_id;

                div.innerHTML = `
                    <span>${thread.titulo}</span>
                    <span class="badge ${badgeClass}">${statusLabel}</span>
                `;

                // Reanexa evento de clique
                div.addEventListener('click', () => {
                    document.querySelectorAll('.duvida-card').forEach(c => c.classList.remove('active'));
                    div.classList.add('active');
                    threadAtual = div.dataset.thread;
                    carregarMensagens(threadAtual);
                    encerrarBtn.classList.remove('d-none');
                });

                lista.appendChild(div);
            });
        }, 'json');
    }

    // Atualiza a cada 5 segundos
    setInterval(() => {
        if(threadAtual) carregarMensagens(threadAtual);
    }, 5000);

</script>
</body>
</html>

