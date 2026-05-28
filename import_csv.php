<?php
require_once 'db.php';

if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="modelo_alunos_edumetrics.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, ['nome', 'email', 'telefone', 'data_nascimento'], ';');
    
    fputcsv($output, ['Ana Custodio', 'ana.custodio@faculdade.edu.br', '(98) 98111-2233', '2002-04-20'], ';');
    fputcsv($output, ['Carlos Eduardo', 'carlos.eduardo@faculdade.edu.br', '(98) 98222-3344', '1998-11-05'], ';');
    fputcsv($output, ['Jessica Lima', 'jessica.lima@faculdade.edu.br', '(98) 98333-4455', '2004-07-12'], ';');
    
    fclose($output);
    exit;
}

$active_page = 'import';
$page_title = 'EduMetrics - Importar Alunos via CSV';
$header_title = 'Importar Dados (CSV)';
$header_subtitle = 'Cadastre alunos em lote enviando um arquivo CSV formatado.';

$imported_count = 0;
$ignored_count = 0;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Erro no upload do arquivo.";
    } else {
        $filePath = $file['tmp_name'];
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        if (strtolower($ext) !== 'csv') {
            $errors[] = "Por favor, envie apenas arquivos com extensão .csv.";
        } else {
            if (($handle = fopen($filePath, "r")) !== false) {
                $bom = fread($handle, 3);
                if ($bom != "\xEF\xBB\xBF") {
                    rewind($handle);
                }
                
                $header = fgetcsv($handle, 1000, ";");
                
                if (count($header) == 1) {
                    rewind($handle);
                    if ($bom == "\xEF\xBB\xBF") fread($handle, 3);
                    $header = fgetcsv($handle, 1000, ",");
                    $delimiter = ",";
                } else {
                    $delimiter = ";";
                }
                
                $header = array_map(function($h) {
                    return trim(strtolower($h));
                }, $header);
                
                $required = ['nome', 'email'];
                $has_required = count(array_intersect($required, $header)) == count($required);
                
                if (!$has_required) {
                    $errors[] = "Cabeçalho do CSV inválido. Deve conter pelo menos as colunas: 'nome' e 'email'.";
                } else {
                    $nome_idx = array_search('nome', $header);
                    $email_idx = array_search('email', $header);
                    $tel_idx = array_search('telefone', $header);
                    $nasc_idx = array_search('data_nascimento', $header);
                    
                    $pdo->beginTransaction();
                    
                    $row_num = 1;
                    
                    $stmt = $pdo->prepare("INSERT INTO alunos (nome, email, telefone, data_nascimento) VALUES (:nome, :email, :telefone, :data_nascimento)");
                    
                    while (($row = fgetcsv($handle, 1000, $delimiter)) !== false) {
                        $row_num++;
                        
                        if (empty($row) || count($row) < 2 || empty(trim($row[$nome_idx]))) {
                            continue;
                        }
                        
                        $nome = trim($row[$nome_idx]);
                        $email = trim($row[$email_idx]);
                        $tel = ($tel_idx !== false && isset($row[$tel_idx])) ? trim($row[$tel_idx]) : null;
                        $nasc = ($nasc_idx !== false && isset($row[$nasc_idx])) ? trim($row[$nasc_idx]) : null;
                        
                        if (empty($nasc)) {
                            $nasc = null;
                        } else {
                            if (strpos($nasc, '/') !== false) {
                                $parts = explode('/', $nasc);
                                if (count($parts) == 3) {
                                    $nasc = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
                                }
                            }
                        }
                        
                        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = "Linha {$row_num}: Email inválido ({$email})";
                            $ignored_count++;
                            continue;
                        }
                        
                        try {
                            $stmt->execute([
                                ':nome' => $nome,
                                ':email' => $email,
                                ':telefone' => $tel,
                                ':data_nascimento' => $nasc
                            ]);
                            $imported_count++;
                        } catch (PDOException $e) {
                            if ($e->getCode() == '23505') {
                                $errors[] = "Linha {$row_num}: O email '{$email}' já está cadastrado.";
                                $ignored_count++;
                            } else {
                                $errors[] = "Linha {$row_num}: Erro ao cadastrar aluno - " . $e->getMessage();
                                $ignored_count++;
                            }
                        }
                    }
                    
                    $pdo->commit();
                    fclose($handle);
                }
            } else {
                $errors[] = "Não foi possível abrir o arquivo CSV.";
            }
        }
    }
}

require_once 'header.php';
?>

<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <h3 style="margin-top: 0; margin-bottom: 1rem; font-size: 1.25rem;">Selecione o arquivo CSV</h3>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 1.5rem; line-height: 1.6;">
                Selecione o arquivo de dados dos alunos salvos em formato CSV. O delimitador deve ser ponto e vírgula (<code>;</code>) ou vírgula (<code>,</code>).
            </p>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="csv-uploader-box">
                    <span class="csv-icon">📂</span>
                    <h4 style="margin-bottom: 0.5rem;">Arraste ou clique para selecionar</h4>
                    <span style="font-size: 0.8rem; color: var(--text-muted); display: block; margin-bottom: 1.5rem;">Arquivos .csv com cabeçalho</span>
                    <input type="file" name="csv_file" accept=".csv" required style="cursor: pointer;">
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <span>📤</span> Processar e Importar Alunos
                </button>
            </form>
        </div>
    </div>
    
    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <h3 style="margin-top: 0; margin-bottom: 1rem; font-size: 1.25rem; color: var(--primary);">Instruções de Formatação</h3>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 1.2rem; line-height: 1.6;">
                Para que a importação funcione perfeitamente, o seu arquivo CSV precisa seguir a estrutura de colunas exata demonstrada no modelo.
            </p>
            
            <div style="background: rgba(0, 0, 0, 0.2); padding: 1.2rem; border-radius: 12px; border: 1px solid var(--border); font-family: monospace; font-size: 0.85rem; color: #a7f3d0; margin-bottom: 1.5rem;">
                <strong>nome;email;telefone;data_nascimento</strong><br>
                Pedro Alvares;pedro@gmail.com;(98) 9811-2233;2001-10-30<br>
                Maria Bonita;maria@hotmail.com;;1995-03-24
            </div>
            
            <h4 style="margin-bottom: 0.5rem; color: white; font-size: 0.95rem;">Regras Importantes:</h4>
            <ul style="list-style-position: inside; color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem; display: flex; flex-direction: column; gap: 0.4rem;">
                <li>O campo <strong style="color: white;">nome</strong> e <strong style="color: white;">email</strong> são obrigatórios.</li>
                <li>O campo <strong style="color: white;">email</strong> deve ser único no sistema.</li>
                <li>O formato da data de nascimento deve ser <strong style="color: white;">AAAA-MM-DD</strong> ou <strong style="color: white;">DD/MM/AAAA</strong>.</li>
            </ul>
        </div>
        
        <a href="import_csv.php?download_template=1" class="btn btn-secondary" style="width: 100%;">
            <span>📥</span> Baixar Modelo CSV Planilha
        </a>
    </div>
</div>

<?php if ($_SERVER['REQUEST_METHOD'] == 'POST'): ?>
    <section class="card" style="margin-top: 2rem; border-color: <?php echo !empty($errors) && $imported_count == 0 ? 'var(--danger)' : 'var(--success)'; ?>">
        <h3 style="margin-top: 0; margin-bottom: 1.5rem;">Resultado do Processamento</h3>
        
        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 1.5rem;">
            <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); padding: 1.5rem; border-radius: 12px; text-align: center;">
                <span style="font-size: 1.8rem; display: block; margin-bottom: 0.3rem;">✅</span>
                <span style="font-size: 1.8rem; font-weight: 700; color: var(--success);"><?php echo $imported_count; ?></span>
                <span style="display: block; font-size: 0.9rem; color: var(--text-muted); margin-top: 0.2rem;">Alunos Importados</span>
            </div>
            
            <div style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2); padding: 1.5rem; border-radius: 12px; text-align: center;">
                <span style="font-size: 1.8rem; display: block; margin-bottom: 0.3rem;">⚠️</span>
                <span style="font-size: 1.8rem; font-weight: 700; color: var(--warning);"><?php echo $ignored_count; ?></span>
                <span style="display: block; font-size: 0.9rem; color: var(--text-muted); margin-top: 0.2rem;">Linhas Ignoradas</span>
            </div>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div style="background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.15); border-radius: 12px; padding: 1.5rem;">
                <h4 style="margin-top: 0; margin-bottom: 0.8rem; color: #f87171;">Alertas e Log de Erros:</h4>
                <div style="max-height: 250px; overflow-y: auto; font-family: monospace; font-size: 0.85rem; color: #fca5a5; display: flex; flex-direction: column; gap: 0.5rem;">
                    <?php foreach ($errors as $err): ?>
                        <div>• <?php echo htmlspecialchars($err); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.15); border-radius: 12px; padding: 1rem; color: #a7f3d0; text-align: center; font-size: 0.95rem;">
                🎉 Importação concluída com sucesso sem nenhum erro registrado!
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php
require_once 'footer.php';
?>
