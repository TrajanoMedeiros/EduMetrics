<?php
$host = '127.0.0.1';
$port = '5438';
$dbname = 'postgres';
$user = 'postgres';
$password = 'postgres';

try {
    if (!extension_loaded('pdo_pgsql')) {
        throw new PDOException("O driver 'pdo_pgsql' não está instalado ou ativado no seu PHP. Por favor, instale o driver PostgreSQL para o PHP.");
    }
    
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Erro de Conexão - Banco de Dados</title>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
        <style>
            :root {
                --bg: #0f172a;
                --card-bg: #1e293b;
                --border: #334155;
                --text: #f8fafc;
                --text-secondary: #94a3b8;
                --primary: #4f46e5;
                --danger: #dc2626;
            }
            body {
                font-family: 'Outfit', sans-serif;
                background-color: var(--bg);
                color: var(--text);
                margin: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
            }
            .container {
                width: 100%;
                max-width: 600px;
                padding: 2rem;
                box-sizing: border-box;
            }
            .card {
                background: var(--card-bg);
                border: 1px solid var(--border);
                border-radius: 20px;
                padding: 2.5rem;
                text-align: center;
            }
            .error-icon {
                font-size: 4rem;
                color: var(--danger);
                margin-bottom: 1.5rem;
            }
            h1 {
                margin: 0 0 1rem 0;
                font-weight: 700;
                font-size: 1.8rem;
                color: var(--danger);
            }
            p {
                color: var(--text-secondary);
                line-height: 1.6;
                margin-bottom: 2rem;
            }
            .instructions {
                background: rgba(0, 0, 0, 0.2);
                border-radius: 12px;
                padding: 1.5rem;
                text-align: left;
                border: 1px solid var(--border);
            }
            .instructions h3 {
                margin-top: 0;
                color: var(--primary);
                font-size: 1.1rem;
            }
            code {
                background: #1e293b;
                padding: 0.2rem 0.5rem;
                border-radius: 4px;
                font-family: monospace;
                color: #f43f5e;
                display: inline-block;
                margin: 0.2rem 0;
            }
            .code-block {
                background: #0f172a;
                padding: 1rem;
                border-radius: 8px;
                font-family: 'Courier New', Courier, monospace;
                font-size: 0.9rem;
                overflow-x: auto;
                color: #38bdf8;
                border: 1px solid var(--border);
                margin: 0.5rem 0;
            }
            .btn {
                display: inline-block;
                background: var(--primary);
                color: white;
                text-decoration: none;
                padding: 0.8rem 2rem;
                border-radius: 50px;
                font-weight: 600;
                margin-top: 1.5rem;
                border: none;
                cursor: pointer;
            }
            .btn:hover {
                background: #4338ca;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="card">
                <div class="error-icon">⚠️</div>
                <h1>Ops! Erro de Conexão com o Banco</h1>
                <p>Não foi possível conectar ao banco de dados PostgreSQL. Veja os detalhes abaixo:</p>
                
                <div class="instructions">
                    <?php if (!extension_loaded('pdo_pgsql')): ?>
                        <h3>Falta o Driver PDO PGSQL no seu PHP</h3>
                        <p>O driver <code>pdo_pgsql</code> é necessário para o PHP se comunicar com o PostgreSQL. Para resolver no Linux (Ubuntu/Debian), execute no terminal:</p>
                        <div class="code-block">
                            sudo apt-get update<br>
                            sudo apt-get install -y php-pgsql php8.3-pgsql
                        </div>
                        <p>Depois de instalar, certifique-se de reiniciar o servidor embutido do PHP se ele estiver ativo.</p>
                    <?php else: ?>
                        <h3>Erro do Banco de Dados</h3>
                        <p>Verifique se o seu contêiner PostgreSQL está rodando na porta <code>5438</code> conforme configurado no <code>application.properties</code>:</p>
                        <div class="code-block">
                            <?php echo htmlspecialchars($e->getMessage()); ?>
                        </div>
                        <p>Certifique-se de que o Postgres está ativo e a porta está exposta corretamente.</p>
                    <?php endif; ?>
                </div>
                
                <button onclick="window.location.reload();" class="btn">Tentar Novamente 🔄</button>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
