<?php

putenv("OPENSSL_CONF=C:\\xampp\\apache\\conf\\openssl.cnf");

$texto = $_POST["texto"] ?? "";

if ($texto != "") {

    // MD5
    $md5 = md5($texto);

    // Base64
    $base = base64_encode($texto);
    $baseVolta = base64_decode($base);

    // SHA-256
    $sha = hash("sha256", $texto);

    // AES
    $chave = "12345678901234567890123456789012";
    $iv = "1234567890123456";

    $aes = openssl_encrypt(
        $texto,
        "AES-256-CBC",
        $chave,
        0,
        $iv
    );

    $aesVolta = openssl_decrypt(
        $aes,
        "AES-256-CBC",
        $chave,
        0,
        $iv
    );


    // RSA
    $chaves = openssl_pkey_new([
        "private_key_bits" => 2048,
        "private_key_type" => OPENSSL_KEYTYPE_RSA
    ]);

    if ($chaves === false) {
        die("Erro ao criar RSA: " . openssl_error_string());
    }

    openssl_pkey_export($chaves, $privada);

    $info = openssl_pkey_get_details($chaves);
    $publica = $info["key"];

    openssl_public_encrypt(
        $texto,
        $rsa,
        $publica
    );

    openssl_private_decrypt(
        $rsa,
        $rsaVolta,
        $privada
    );


    // ECC
    $ecc = openssl_pkey_new([
        "private_key_type" => OPENSSL_KEYTYPE_EC,
        "curve_name" => "prime256v1"
    ]);

    openssl_pkey_export($ecc, $eccPrivada);

    $eccInfo = openssl_pkey_get_details($ecc);
    $eccPublica = $eccInfo["key"];

    openssl_sign(
        $texto,
        $assinatura,
        $eccPrivada,
        OPENSSL_ALGO_SHA256
    );

    $verificacao = openssl_verify(
        $texto,
        $assinatura,
        $eccPublica,
        OPENSSL_ALGO_SHA256
    );
}

?>

<form method="POST">

    <input type="text" name="texto" required>

    <button type="submit">Testar</button>

</form>

<?php

if ($texto != "") {

    echo "<h2>Texto original</h2>";
    echo htmlspecialchars($texto);


    echo "<h2>MD5</h2>";
    echo "Hash: " . $md5;
    echo "<br>Não pode ser descriptografado.";


    echo "<h2>Base64</h2>";
    echo "Codificado: " . $base;
    echo "<br>Decodificado: " . $baseVolta;


    echo "<h2>SHA-256</h2>";
    echo "Hash: " . $sha;
    echo "<br>Não pode ser descriptografado.";


    echo "<h2>AES-256</h2>";
    echo "Criptografado: " . $aes;
    echo "<br>Descriptografado: " . $aesVolta;


    echo "<h2>RSA</h2>";
    echo "Criptografado: " . bin2hex($rsa);
    echo "<br>Descriptografado: " . $rsaVolta;


    echo "<h2>ECC</h2>";
    echo "Assinatura: " . bin2hex($assinatura);

    if ($verificacao == 1) {
        echo "<br>Verificação: Assinatura válida";
    } else {
        echo "<br>Verificação: Assinatura inválida";
    }
}

?>