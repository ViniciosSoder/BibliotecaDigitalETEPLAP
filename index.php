<?php
/*
 * PROJETO INTEGRADOR I — Sistema de Empréstimos da Biblioteca Escolar
 * Arquivo principal (index.php) em PHP puro + arquivo CSV como base de dados.
 *
 * Para facilitar a leitura e a explicação no seminário, o código segue 4 etapas:
 *   1) Definir onde fica o arquivo CSV com os dados dos livros;
 *   2) Criar duas funções auxiliares (ler todos os livros / salvar todos os livros);
 *   3) Receber e processar as ações enviadas pelos formulários da página;
 *   4) Montar o HTML da tela exibindo os livros cadastrados.
 */

// --------------------------------------------------------------------------
// 1) LOCALIZAÇÃO DO ARQUIVO CSV
// --------------------------------------------------------------------------

// __DIR__ é um recurso pronto do PHP ("constante mágica") que já vem preenchido
// com o caminho da pasta onde este arquivo index.php está salvo.
// Juntamos __DIR__ com '/dados/livros.csv' para montar o caminho completo do arquivo
// e guardar esse texto na variável $CAMINHO_CSV (criada aqui por nós).
$CAMINHO_CSV = __DIR__ . '/dados/livros.csv'; // Ele está concatenando o diretório princial com o do .csv!!!


// --------------------------------------------------------------------------
// 2) FUNÇÕES DE LEITURA E ESCRITA DO CSV
// --------------------------------------------------------------------------

// Criamos a função "lerLivros". O que vai dentro dos parênteses ($caminho) é um
// "parâmetro": um nome temporário criado aqui para receber o caminho do arquivo
// apenas na hora em que alguém chamar essa função (por exemplo: lerLivros($CAMINHO_CSV)).
// Ela não retorna nada automaticamente pelos parênteses; o valor devolvido ao final
// é o que vier depois da palavra "return" lá no fim da função.
function lerLivros($caminho) {
    // Criamos aqui uma lista vazia ($livros = []) para ir guardando cada livro lido.
    $livros = [];

    // file_exists() é uma função PRONTA do PHP (não fomos nós que criamos).
    // Ela verifica se o arquivo existe no disco. O "!" na frente significa "não":
    // "se o arquivo NÃO existir, já devolve a lista vazia e encerra a função".
    if (!file_exists($caminho)) {
        return $livros;
    }

    // fopen() é função pronta do PHP para abrir o arquivo; o 'r' significa "apenas leitura" (read).
    $arquivo = fopen($caminho, 'r');

    // fgetcsv() é função pronta do PHP que lê uma linha de um arquivo CSV e já separa
    // os valores em colunas. A primeira linha costuma ser o cabeçalho (id, titulo, autor...).
    $cabecalho = fgetcsv($arquivo);

    // Este laço "while" repete enquanto houver linhas para ler no arquivo.
    // A cada volta, $linha recebe uma linha do CSV (um livro).
    while (($linha = fgetcsv($arquivo)) !== false) {
        // array_combine() é função pronta do PHP que junta os nomes das colunas ($cabecalho)
        // com os valores daquela linha ($linha), formando um registro organizado por nome do campo
        // (ex.: 'titulo' => 'Dom Casmurro'). Em seguida, $livros[] coloca esse livro no fim da lista.
        $livros[] = array_combine($cabecalho, $linha);
    }

    // fclose() é função pronta do PHP para fechar o arquivo após terminar a leitura.
    fclose($arquivo);

    // Devolve a lista completa de livros para quem chamou lerLivros().
    return $livros;
}

// Criamos a função "salvarLivros", que recebe dois dados de entrada:
// $caminho (onde salvar o CSV) e $livros (a lista atualizada de livros).
function salvarLivros($caminho, $livros) {
    // fopen() com 'w' (write) abre o arquivo para escrita apagando o conteúdo anterior,
    // permitindo reescrever o arquivo inteiro com a lista atualizada.
    $arquivo = fopen($caminho, 'w');

    // fputcsv() é função pronta do PHP que escreve uma linha formatada como CSV.
    // Aqui escrevemos primeiro a linha com os nomes das colunas.
    fputcsv($arquivo, ['id', 'titulo', 'autor', 'status', 'emprestado_para']);

    // "foreach" percorre cada item da lista $livros, chamando cada item de $livro.
    foreach ($livros as $livro) {
        // Escreve uma linha no CSV com os dados deste livro específico.
        fputcsv($arquivo, [
            $livro['id'],
            $livro['titulo'],
            $livro['autor'],
            $livro['status'],
            $livro['emprestado_para'],
        ]);
    }

    // Fecha o arquivo após salvar.
    fclose($arquivo);
}


// --------------------------------------------------------------------------
// 3) TRATAR AS AÇÕES ENVIADAS PELOS FORMULÁRIOS (MÉTODO POST)
// --------------------------------------------------------------------------

// $_SERVER e $_POST são arrays prontos do PHP com dados da requisição HTTP.
// Aqui conferimos: 1) se o formulário foi enviado via POST; e 2) se existe o campo
// escondido "acao" dizendo qual botão foi clicado (adicionar, remover, emprestar ou devolver).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {

    // Chamamos nossa função lerLivros() passando $CAMINHO_CSV para carregar os livros atuais.
    $livros = lerLivros($CAMINHO_CSV);

    // Guardamos em $acao qual operação foi solicitada.
    $acao = $_POST['acao'];

    // --- AÇÃO 1: ADICIONAR LIVRO ---
    if ($acao === 'adicionar') {
        // trim() é função pronta do PHP que remove espaços sobrando no começo e no fim do texto.
        $titulo = trim($_POST['titulo']);
        $autor  = trim($_POST['autor']);

        // Só cadastra se título e autor não estiverem vazios.
        if ($titulo !== '' && $autor !== '') {
            // Descobre qual é o maior ID já usado para gerar o próximo número sem repetir.
            // Se não houver nenhum livro ainda, começa com 0 (e o próximo será 1).
            $maiorId = 0;
            foreach ($livros as $livro) {
                // max() e (int) são recursos do PHP: (int) converte o texto do ID para número inteiro,
                // e max() guarda o maior valor encontrado entre $maiorId e o ID atual.
                $maiorId = max($maiorId, (int) $livro['id']);
            }

            // Adiciona o novo livro no fim da lista $livros, começando como "disponivel".
            $livros[] = [
                'id'              => $maiorId + 1,
                'titulo'          => $titulo,
                'autor'           => $autor,
                'status'          => 'disponivel',
                'emprestado_para' => '',
            ];

            // Salva a lista atualizada no arquivo CSV.
            salvarLivros($CAMINHO_CSV, $livros);
        }
    }

    // --- AÇÃO 2: REMOVER LIVRO ---
    if ($acao === 'remover') {
        // Pega o ID do livro que o usuário clicou para remover.
        $idRemover = $_POST['id'];

        // array_filter() é função pronta do PHP que filtra uma lista mantendo apenas
        // os itens que atendem à condição. Aqui mantemos todos os livros cujo ID é
        // DIFERENTE (!=) de $idRemover — na prática, o livro escolhido sai da lista.
        $livros = array_filter($livros, function ($livro) use ($idRemover) {
            return $livro['id'] != $idRemover;
        });

        // Atualiza o arquivo CSV sem o livro removido.
        salvarLivros($CAMINHO_CSV, $livros);
    }

    // --- AÇÃO 3: EMPRESTAR LIVRO ---
    if ($acao === 'emprestar') {
        $idEmprestar = $_POST['id'];
        $nome = trim($_POST['nome']);

        // Só registra o empréstimo se o nome de quem pegou foi preenchido.
        if ($nome !== '') {
            // O "&" antes de $livro ("por referência") faz com que alterações em $livro
            // modifiquem diretamente o item dentro de $livros, e não apenas uma cópia temporária.
            foreach ($livros as &$livro) {
                if ($livro['id'] == $idEmprestar) {
                    $livro['status'] = 'emprestado';
                    $livro['emprestado_para'] = $nome;
                }
            }
            // unset() é função pronta do PHP; aqui desfaz o vínculo de referência de $livro
            // por segurança, evitando que ele continue apontando para o último item da lista.
            unset($livro);

            // Salva a alteração no arquivo CSV.
            salvarLivros($CAMINHO_CSV, $livros);
        }
    }

    // --- AÇÃO 4: DEVOLVER LIVRO ---
    if ($acao === 'devolver') {
        $idDevolver = $_POST['id'];

        // Localiza o livro pelo ID e volta o status para "disponivel", limpando o nome.
        foreach ($livros as &$livro) {
            if ($livro['id'] == $idDevolver) {
                $livro['status'] = 'disponivel';
                $livro['emprestado_para'] = '';
            }
        }
        unset($livro);

        // Salva a alteração no arquivo CSV.
        salvarLivros($CAMINHO_CSV, $livros);
    }

    // header('Location: index.php') envia uma resposta ao navegador pedindo para ele
    // recarregar a página index.php via GET. Isso evita que, se alguém apertar F5 (atualizar),
    // o navegador reenvie o mesmo formulário POST sem querer (padrão Post/Redirect/Get).
    header('Location: index.php');
    // exit encerra imediatamente a execução do script PHP após o redirecionamento.
    exit;
}


// --------------------------------------------------------------------------
// 4) CARREGAR DADOS PARA EXIBIR NA TELA (APENAS LEITURA)
// --------------------------------------------------------------------------

// Lê os livros atualizados do CSV para montar o HTML logo abaixo.
$livros = lerLivros($CAMINHO_CSV);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Biblioteca Escolar</title>
    <!-- Liga este HTML ao arquivo de estilos visuais style.css -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="janela">

    <!-- Cabeçalho visual imitando uma janela de programa/editor -->
    <div class="barra-titulo">
        <span>Biblioteca.exe — Controle de Empréstimos</span>
    </div>

    <div class="conteudo">

        <!-- ================= FORMULÁRIO: ADICIONAR LIVRO ================= -->
        <fieldset class="painel">
            <legend>Adicionar livro</legend>
            <!-- method="post" envia os campos para este mesmo index.php via POST -->
            <form method="post" class="form-linha">
                <!-- Campo oculto (hidden) avisa ao PHP qual ação deve ser executada -->
                <input type="hidden" name="acao" value="adicionar">

                <label>
                    Título
                    <input type="text" name="titulo" required>
                </label>

                <label>
                    Autor
                    <input type="text" name="autor" required>
                </label>

                <button type="submit">Adicionar</button>
            </form>
        </fieldset>

        <!-- ================= LISTA DE LIVROS (ACERVO) ================= -->
        <fieldset class="painel">
            <legend>Acervo</legend>

            <!-- empty() é função pronta do PHP: verifica se a lista $livros está vazia -->
            <?php if (empty($livros)): ?>
                <p class="vazio">Nenhum livro cadastrado ainda.</p>
            <?php endif; ?>

            <!-- Percorre cada livro da lista para criar uma linha dele na tela -->
            <?php foreach ($livros as $livro): ?>
                <?php
                    // Cria uma variável booleana (verdadeiro/falso) para facilitar
                    // verificar abaixo se este livro está emprestado no momento.
                    $emprestado = ($livro['status'] === 'emprestado');
                ?>
                <div class="linha-livro">

                    <div class="info-livro">
                        <!--
                            htmlspecialchars() é função pronta do PHP que converte caracteres
                            especiais em texto seguro para HTML, evitando que símbolos digitem
                            algo que quebre a página.
                            Se $emprestado for verdadeiro, adiciona a classe "titulo-opaco"
                            (definida no style.css) para deixar o título visualmente apagado.
                        -->
                        <span class="titulo <?php echo $emprestado ? 'titulo-opaco' : ''; ?>">
                            <?php echo htmlspecialchars($livro['titulo']); ?>
                        </span>
                        <span class="autor">— <?php echo htmlspecialchars($livro['autor']); ?></span>

                        <!-- Se estiver emprestado, mostra abaixo de quem está o livro -->
                        <?php if ($emprestado): ?>
                            <div class="emprestado-para">
                                Emprestado para: <strong><?php echo htmlspecialchars($livro['emprestado_para']); ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="acoes-livro">
                        <?php if ($emprestado): ?>
                            <!-- Quando está emprestado, exibe o botão de Devolver enviando o ID -->
                            <form method="post">
                                <input type="hidden" name="acao" value="devolver">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($livro['id']); ?>">
                                <button type="submit">Devolver</button>
                            </form>
                        <?php else: ?>
                            <!-- Quando está disponível, exibe o campo de nome e o botão de Emprestar -->
                            <form method="post" class="form-emprestar">
                                <input type="hidden" name="acao" value="emprestar">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($livro['id']); ?>">
                                <input type="text" name="nome" placeholder="Nome de quem vai pegar" required>
                                <button type="submit">Emprestar</button>
                            </form>
                        <?php endif; ?>

                        <!-- Botão Remover fica disponível em qualquer status; pede confirmação antes -->
                        <form method="post" onsubmit="return confirm('Remover este livro do acervo?');">
                            <input type="hidden" name="acao" value="remover">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($livro['id']); ?>">
                            <button type="submit" class="botao-remover">Remover</button>
                        </form>
                    </div>

                </div>
            <?php endforeach; ?>

        </fieldset>

    </div>
</div>

</body>
</html>
