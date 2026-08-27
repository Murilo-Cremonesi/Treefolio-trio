<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Laboratório Interativo de Criptografia em PHP</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background-color: #f4f4f9; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 25px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        h2 { margin-top: 0; color: #1a73e8; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; margin: 8px 0; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { background-color: #1a73e8; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        button:hover { background-color: #1557b0; }
        .resultado { background-color: #eef2ff; padding: 15px; border-left: 4px solid #1a73e8; margin-top: 15px; word-break: break-all; }
        code { font-family: monospace; }
    </style>
</head>
<body>

<h1>Laboratório Interativo de Criptografia</h1>

<div class="card">
    <h2>1. Hash Unidirecional (Simulação de Cadastro e Login)</h2>
    <form method="POST">
        <label>Digite uma senha:</label>
        <input type="password" name="senha_input" placeholder="Sua senha secreta" required>
        <button type="submit" name="acao" value="gerar_hash">Gerar Hash da Senha</button>
    </form>

    <?php if (isset($_POST['acao']) && $_POST['acao'] === 'gerar_hash'): ?>
        <?php 
            $senha = $_POST['senha_input'];
            $hash = password_hash($senha, PASSWORD_DEFAULT);
        ?>
        <div class="resultado">
            <p><strong>Senha digitada:</strong> <?= htmlspecialchars($senha) ?></p>
            <p><strong>Hash gerado (Bcrypt):</strong> <code><?= $hash ?></code></p>
            <p><strong>Status de Verificação:</strong> 
                <?= password_verify($senha, $hash) ? '✅ Senha verificada com sucesso!' : '❌ Falha' ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>2. Criptografia Simétrica (AES-256-CBC)</h2>
    <form method="POST">
        <label>Mensagem Secreta:</label>
        <input type="text" name="msg_simetrica" placeholder="Ex: Meu número de cartão é 1234..." required>
        <label>Chave Secreta:</label>
        <input type="text" name="chave_simetrica" placeholder="Sua chave privada" required>
        <button type="submit" name="acao" value="simetrica">Criptografar e Descriptografar</button>
    </form>

    <?php if (isset($_POST['acao']) && $_POST['acao'] === 'simetrica'): ?>
        <?php 
            $msg = $_POST['msg_simetrica'];
            $chave = hash('sha256', $_POST['chave_simetrica'], true); // Força 32 bytes
            $iv = openssl_random_pseudo_bytes(16);

            $criptografado = openssl_encrypt($msg, 'AES-256-CBC', $chave, 0, $iv);
            $descriptografado = openssl_decrypt($criptografado, 'AES-256-CBC', $chave, 0, $iv);
        ?>
        <div class="resultado">
            <p><strong>Mensagem Original:</strong> <?= htmlspecialchars($msg) ?></p>
            <p><strong>Texto Criptografado (Base64):</strong> <code><?= $criptografado ?></code></p>
            <p><strong>Vetor de Inicialização (IV hex):</strong> <code><?= bin2hex($iv) ?></code></p>
            <p><strong>Texto Descriptografado com a Chave:</strong> <?= htmlspecialchars($descriptografado) ?></p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>