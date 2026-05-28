<?php
require_once 'db.php';

$success = null;
$error = null;

if (isset($_POST['execute_setup'])) {
    try {
        $sql = file_get_contents('schema.sql');
        if ($sql === false) {
            throw new Exception("Não foi possível ler o arquivo 'schema.sql'. Certifique-se de que ele existe na raiz do projeto.");
        }
        
        $pdo->exec($sql);
        $success = true;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuração do Banco de Dados</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .setup-container {
            max-width: 650px;
            margin: 4rem auto;
            padding: 0 1.5rem;
        }
        .setup-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 24px;
            padding: 3rem;
            text-align: center;
        }
        .sql-icon {
            font-size: 4.5rem;
            margin-bottom: 1.5rem;
            display: inline-block;
        }
        .feature-list {
            text-align: left;
            margin: 2rem 0;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 16px;
            padding: 1.5rem 2rem;
            border: 1px solid #334155;
        }
        .feature-item {
            display: flex;
            align-items: center;
            margin: 0.8rem 0;
            font-size: 0.95rem;
            color: #e2e8f0;
        }
        .feature-icon {
            margin-right: 0.8rem;
            color: #10b981;
            font-weight: bold;
        }
        .alert-success-box {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            color: #a7f3d0;
            text-align: left;
        }
        .alert-error-box {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            color: #fca5a5;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-card">
            <div class="sql-icon">🗄️</div>
            <h1>EduMetrics Database Setup</h1>
            <p class="subtitle" style="color: #94a3b8; font-size: 1.1rem; margin-top: -0.5rem; margin-bottom: 2rem;">
                Criação automática do esquema de banco de dados para a apresentação
            </p>

            <?php if ($success): ?>
                <div class="alert-success-box">
                    <h3 style="margin-top: 0; color: #34d399; font-size: 1.2rem;">🎉 Banco de Dados Inicializado com Sucesso!</h3>
                    <p style="margin-bottom: 0; font-size: 0.95rem; line-height: 1.6;">
                        Tabelas criadas, views e triggers instalados perfeitamente, e os dados fictícios iniciais foram gerados com sucesso no banco de dados.
                    </p>
                </div>
                
                <a href="index.php" class="btn btn-primary" style="display: block; width: 100%; box-sizing: border-box; text-decoration: none;">
                    Ir para o Dashboard 🚀
                </a>

            <?php else: ?>
                
                <?php if ($error): ?>
                    <div class="alert-error-box">
                        <h3 style="margin-top: 0; color: #f87171;">❌ Falha ao executar o setup</h3>
                        <p style="margin-bottom: 0; font-family: monospace; font-size: 0.85rem; overflow-x: auto; white-space: pre-wrap;">
                            <?php echo htmlspecialchars($error); ?>
                        </p>
                    </div>
                <?php endif; ?>

                <p style="color: #e2e8f0; line-height: 1.6;">
                    Ao clicar no botão abaixo, o sistema irá ler e executar o arquivo <code>schema.sql</code> para estruturar e popular o banco de dados PostgreSQL.
                </p>

                <div class="feature-list">
                    <h4 style="margin-top: 0; margin-bottom: 1rem; color: #818cf8;">O que será instalado:</h4>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span><strong>Tabelas Fundamentais:</strong> Alunos, Cursos, Matrículas e Auditoria.</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span><strong>Views:</strong> Relatório de Matrículas e Estatísticas dos Cursos.</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span><strong>Triggers:</strong> Validador automático de limite de vagas e Auditor de Ações.</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span><strong>Carga Inicial:</strong> Dados fictícios de alunos, cursos e matrículas.</span>
                    </div>
                </div>

                <form method="POST">
                    <button type="submit" name="execute_setup" class="btn btn-primary" style="width: 100%; display: block;">
                        Executar Configuração do Banco ⚡
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
