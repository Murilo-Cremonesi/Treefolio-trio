<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Laboratório Interativo de Criptografia em PHP - v2</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background-color: #f4f4f9; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 25px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        h2 { margin-top: 0; color: #1a73e8; }
        h3 { color: #444; }
        input[type="text"], input[type="password"], select { width: 100%; padding: 10px; margin: 8px 0; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { background-color: #1a73e8; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        button:hover { background-color: #1557b0; }
        .resultado { background-color: #eef2ff; padding: 15px; border-left: 4px solid #1a73e8; margin-top: 15px; word-break: break-all; }
        .aviso { background-color: #fff4e5; padding: 12px; border-left: 4px solid #ff9800; margin-top: 15px; font-size: 0.9em; }
        .erro { background-color: #fdecea; padding: 12px; border-left: 4px solid #e53935; margin-top: 15px; }
        code { font-family: monospace; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #ddd; font-size: 0.9em; word-break: break-all; }
    </style>
</head>
<body>

<h1>Laboratório Interativo de Criptografia — v2</h1>
<p>Versão expandida: agora com empacotamento correto de IV, AES-256-GCM (autenticado), comparação de algoritmos de hash e HMAC para integridade.</p>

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
            $hashBcrypt = password_hash($senha, PASSWORD_DEFAULT);
            $hashMd5    = md5($senha);
            $hashSha256 = hash('sha256', $senha);
        ?>
        <div class="resultado">
            <p><strong>Status de Verificação (Bcrypt):</strong>
                <?= password_verify($senha, $hashBcrypt) ? '✅ Senha verificada com sucesso!' : '❌ Falha' ?>
            </p>
            <table>
                <tr><th>Algoritmo</th><th>Hash</th><th>Adequado para senhas?</th></tr>
                <tr><td>Bcrypt (password_hash)</td><td><code><?= $hashBcrypt ?></code></td><td>✅ Sim — lento de propósito, com salt embutido</td></tr>
                <tr><td>SHA-256</td><td><code><?= $hashSha256 ?></code></td><td>❌ Não — rápido demais, vulnerável a força bruta/rainbow tables</td></tr>
                <tr><td>MD5</td><td><code><?= $hashMd5 ?></code></td><td>❌ Não — quebrado e inseguro para qualquer uso criptográfico</td></tr>
            </table>
        </div>
        <div class="aviso">
            <strong>Por que Bcrypt e não SHA-256/MD5?</strong> Hashes rápidos como SHA-256 e MD5 foram feitos para
            verificar integridade de arquivos, não para senhas — uma GPU consegue testar bilhões de combinações
            por segundo. O Bcrypt (via <code>password_hash</code>) é deliberadamente lento e usa um "custo" ajustável,
            o que torna ataques de força bruta impraticáveis.
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>2. Criptografia Simétrica — AES-256-CBC (com IV empacotado corretamente)</h2>
    <p class="aviso">Diferente da v1, aqui o IV é gerado, usado e <strong>guardado junto com o texto cifrado</strong> —
    é assim que funciona na prática, já que sem o IV é impossível descriptografar depois.</p>
    <form method="POST">
        <label>Mensagem Secreta:</label>
        <input type="text" name="msg_simetrica" placeholder="Ex: mensagem confidencial" required>
        <label>Chave Secreta:</label>
        <input type="text" name="chave_simetrica" placeholder="Sua chave privada" required>
        <button type="submit" name="acao" value="simetrica">Criptografar e Descriptografar</button>
    </form>

    <?php if (isset($_POST['acao']) && $_POST['acao'] === 'simetrica'): ?>
        <?php
            $msg   = $_POST['msg_simetrica'];
            $chave = hash('sha256', $_POST['chave_simetrica'], true); // deriva 32 bytes

            $iv = openssl_random_pseudo_bytes(16);
            $criptografadoRaw = openssl_encrypt($msg, 'AES-256-CBC', $chave, OPENSSL_RAW_DATA, $iv);

            // Empacota IV + ciphertext num único pacote transportável
            $pacote = base64_encode($iv . $criptografadoRaw);

            // --- Simula uma "nova requisição" desempacotando o pacote acima ---
            $dados          = base64_decode($pacote);
            $ivRecuperado   = substr($dados, 0, 16);
            $ciphertextSó   = substr($dados, 16);
            $descriptografado = openssl_decrypt($ciphertextSó, 'AES-256-CBC', $chave, OPENSSL_RAW_DATA, $ivRecuperado);
        ?>
        <div class="resultado">
            <p><strong>Mensagem Original:</strong> <?= htmlspecialchars($msg) ?></p>
            <p><strong>Pacote (IV + ciphertext, Base64) — isto é o que você armazena/envia:</strong><br>
                <code><?= $pacote ?></code></p>
            <p><strong>Descriptografado a partir do pacote:</strong> <?= htmlspecialchars($descriptografado) ?></p>
        </div>
        <div class="aviso">
            <strong>Atenção:</strong> CBC por si só não garante integridade — alguém pode alterar bytes do
            ciphertext sem que você perceba. Veja a seção 3 (GCM) ou 4 (HMAC) para isso.
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>3. Criptografia Simétrica Autenticada — AES-256-GCM</h2>
    <p class="aviso">GCM combina criptografia com uma "tag de autenticação": se o ciphertext for alterado,
    a descriptografia falha em vez de devolver dados corrompidos silenciosamente.</p>
    <form method="POST">
        <label>Mensagem Secreta:</label>
        <input type="text" name="msg_gcm" placeholder="Ex: dado sensível" required>
        <label>Chave Secreta:</label>
        <input type="text" name="chave_gcm" placeholder="Sua chave privada" required>
        <button type="submit" name="acao" value="gcm">Criptografar com GCM</button>
    </form>

    <?php if (isset($_POST['acao']) && $_POST['acao'] === 'gcm'): ?>
        <?php
            $msg   = $_POST['msg_gcm'];
            $chave = hash('sha256', $_POST['chave_gcm'], true);
            $iv    = openssl_random_pseudo_bytes(12); // GCM usa IV de 12 bytes por padrão
            $tag   = '';

            $criptografadoRaw = openssl_encrypt($msg, 'aes-256-gcm', $chave, OPENSSL_RAW_DATA, $iv, $tag);
            $pacote = base64_encode($iv . $tag . $criptografadoRaw);

            // Desempacota
            $dados        = base64_decode($pacote);
            $ivRec        = substr($dados, 0, 12);
            $tagRec       = substr($dados, 12, 16); // tag GCM tem 16 bytes
            $ciphertextRec = substr($dados, 28);

            $descriptografado = openssl_decrypt($ciphertextRec, 'aes-256-gcm', $chave, OPENSSL_RAW_DATA, $ivRec, $tagRec);
        ?>
        <div class="resultado">
            <p><strong>Mensagem Original:</strong> <?= htmlspecialchars($msg) ?></p>
            <p><strong>Pacote (IV + Tag + ciphertext, Base64):</strong><br><code><?= $pacote ?></code></p>
            <p><strong>Descriptografado:</strong>
                <?= $descriptografado !== false ? htmlspecialchars($descriptografado) : '❌ Falha na verificação de autenticidade' ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>4. Integridade de Mensagem com HMAC</h2>
    <p class="aviso">Se você precisar usar CBC (sem autenticação embutida) mas ainda quer detectar adulteração,
    o padrão é anexar um HMAC calculado sobre o ciphertext.</p>
    <form method="POST">
        <label>Mensagem:</label>
        <input type="text" name="msg_hmac" placeholder="Ex: transferir R$500 para conta X" required>
        <label>Chave secreta do HMAC:</label>
        <input type="text" name="chave_hmac" placeholder="Chave compartilhada" required>
        <button type="submit" name="acao" value="hmac">Gerar e Verificar HMAC</button>
    </form>

    <?php if (isset($_POST['acao']) && $_POST['acao'] === 'hmac'): ?>
        <?php
            $msg   = $_POST['msg_hmac'];
            $chave = $_POST['chave_hmac'];
            $hmac  = hash_hmac('sha256', $msg, $chave);

            // Simula verificação do lado de quem recebe a mensagem + hmac
            $hmacRecalculado = hash_hmac('sha256', $msg, $chave);
            $integridadeOk   = hash_equals($hmac, $hmacRecalculado);
        ?>
        <div class="resultado">
            <p><strong>Mensagem:</strong> <?= htmlspecialchars($msg) ?></p>
            <p><strong>HMAC (SHA-256):</strong> <code><?= $hmac ?></code></p>
            <p><strong>Verificação de Integridade:</strong>
                <?= $integridadeOk ? '✅ Mensagem íntegra, não foi adulterada' : '❌ Mensagem adulterada!' ?>
            </p>
        </div>
        <div class="aviso">
            Note o uso de <code>hash_equals()</code> em vez de <code>==</code> para comparar os HMACs —
            isso evita "timing attacks", onde um atacante mede o tempo de resposta para descobrir o hash
            byte a byte.
        </div>
    <?php endif; ?>
</div>

</body>
</html>
