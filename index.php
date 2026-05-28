<?php
// index.php - Dashboard & Gerador de Relatórios Personalizados (Pesquisa Interativa)
require_once 'db.php';

// Ativar menu do Dashboard
$active_page = 'dashboard';
$page_title = 'EduMetrics - Dashboard & Relatórios';
$header_title = 'Dashboard & Relatórios';
$header_subtitle = 'Gere relatórios customizados, consulte estatísticas e visualize o log de triggers.';

// 1. Verificar se as tabelas já foram criadas. Se não, direciona para setup.php
try {
    $testQuery = $pdo->query("SELECT 1 FROM alunos LIMIT 1");
} catch (PDOException $e) {
    // Redireciona para o setup se as tabelas não existirem
    header("Location: setup.php");
    exit;
}

// 2. Obter Estatísticas Gerais do Sistema
$stat_total_alunos = $pdo->query("SELECT COUNT(*) FROM alunos")->fetchColumn();
$stat_total_cursos = $pdo->query("SELECT COUNT(*) FROM cursos")->fetchColumn();
$stat_matriculas_ativas = $pdo->query("SELECT COUNT(*) FROM matriculas WHERE status = 'Ativo'")->fetchColumn();

// Média de Notas de Alunos Concluídos usando a VIEW vw_estatisticas_cursos
$stat_media_geral = $pdo->query("SELECT COALESCE(ROUND(AVG(media_notas), 2), 0.00) FROM vw_estatisticas_cursos WHERE media_notas > 0")->fetchColumn();

// 3. Buscar lista de cursos para o filtro do relatório
$todos_cursos = $pdo->query("SELECT id, nome FROM cursos ORDER BY nome")->fetchAll();

// 4. Parâmetros da Pesquisa Interativa (Geração de Relatório Personalizado)
$selected_fields = isset($_POST['fields']) ? $_POST['fields'] : ['aluno_nome', 'curso_nome', 'status', 'nota_final'];
$filter_curso = isset($_POST['filter_curso']) ? $_POST['filter_curso'] : 'todos';
$filter_status = isset($_POST['filter_status']) ? $_POST['filter_status'] : 'todos';
$filter_nota = isset($_POST['filter_nota']) ? $_POST['filter_nota'] : '';

// Mapeamento de colunas amigáveis
$fields_map = [
    'aluno_nome' => 'Nome do Aluno',
    'aluno_email' => 'Email',
    'curso_nome' => 'Curso',
    'carga_horaria' => 'Carga Horária (h)',
    'preco' => 'Preço (R$)',
    'data_matricula' => 'Data Matrícula',
    'status' => 'Status',
    'nota_final' => 'Nota Final'
];

// Montar e Executar Consulta com base nos filtros e na VIEW
$report_data = [];
$sql_query_string = ""; // Para mostrar ao professor na tela o SQL gerado! (Super top para faculdade)

if ($_SERVER['REQUEST_METHOD'] == 'POST' || !empty($selected_fields)) {
    // Garantir que temos campos válidos selecionados
    $valid_fields = array_intersect($selected_fields, array_keys($fields_map));
    if (empty($valid_fields)) {
        $valid_fields = ['aluno_nome', 'curso_nome', 'status'];
    }
    
    // Iniciar a busca a partir da VIEW 'vw_relatorio_matriculas'
    $select_part = implode(', ', $valid_fields);
    $query = "SELECT $select_part FROM vw_relatorio_matriculas WHERE 1=1";
    $params = [];
    
    // Aplicar Filtro de Curso
    if ($filter_curso !== 'todos') {
        $query .= " AND curso_id = :curso_id";
        $params[':curso_id'] = $filter_curso;
    }
    
    // Aplicar Filtro de Status
    if ($filter_status !== 'todos') {
        $query .= " AND status = :status";
        $params[':status'] = $filter_status;
    }
    
    // Aplicar Filtro de Nota Mínima
    if ($filter_nota !== '') {
        $query .= " AND nota_final >= :nota_minima";
        $params[':nota_minima'] = floatval($filter_nota);
    }
    
    $query .= " ORDER BY aluno_nome ASC";
    
    // Salvar query legível para exibição didática
    $sql_query_string = $query;
    
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $report_data = $stmt->fetchAll();
    } catch (PDOException $e) {
        $report_error = "Erro ao executar relatório customizado: " . $e->getMessage();
    }
}

// 5. Buscar Logs da Tabela de Auditoria populada pelos TRIGGERS (Apresentação Didática!)
$audit_logs = $pdo->query("SELECT * FROM auditoria_matriculas ORDER BY data_hora DESC LIMIT 5")->fetchAll();

require_once 'header.php';
?>

<!-- Grid de Estatísticas (Widgets Glow) -->
<section class="grid animate-fade-in">
    <div class="card stat-card">
        <div class="stat-info">
            <h3>Total de Alunos</h3>
            <div class="value"><?php echo $stat_total_alunos; ?></div>
        </div>
        <div class="stat-icon primary">👨‍🎓</div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-info">
            <h3>Cursos Ativos</h3>
            <div class="value"><?php echo $stat_total_cursos; ?></div>
        </div>
        <div class="stat-icon secondary">📚</div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-info">
            <h3>Matrículas Ativas</h3>
            <div class="value"><?php echo $stat_matriculas_ativas; ?></div>
        </div>
        <div class="stat-icon success">📝</div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-info">
            <h3>Média Geral de Notas</h3>
            <div class="value"><?php echo $stat_media_geral; ?></div>
        </div>
        <div class="stat-icon warning">⭐</div>
    </div>
</section>

<!-- Gerador de Relatório Personalizado (Pesquisa Interativa) -->
<section class="card report-builder-card animate-fade-in" style="animation-delay: 0.1s;">
    <div class="report-builder-header">
        <span style="font-size: 1.5rem;">⚙️</span>
        <h2>Criador de Relatório Personalizado (Pesquisa Interativa)</h2>
    </div>
    
    <div class="report-builder-body">
        <form method="POST" action="index.php" id="reportForm">
            <!-- Escolha interativa dos campos (Assunto de Relatório Customizável) -->
            <div class="fields-selection-group">
                <div class="fields-title">
                    <span>🗂️</span> Selecione os campos que deseja visualizar no relatório:
                </div>
                <div class="checkbox-grid">
                    <?php foreach ($fields_map as $key => $label): ?>
                        <label class="checkbox-card">
                            <input type="checkbox" name="fields[]" value="<?php echo $key; ?>" 
                                   <?php echo in_array($key, $selected_fields) ? 'checked' : ''; ?>>
                            <span><?php echo $label; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Filtros Interativos -->
            <div class="form-grid">
                <div class="form-group">
                    <label for="filter_curso">Filtro por Curso</label>
                    <select name="filter_curso" id="filter_curso">
                        <option value="todos">-- Todos os Cursos --</option>
                        <?php foreach ($todos_cursos as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($filter_curso == $c['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="filter_status">Filtro por Status</label>
                    <select name="filter_status" id="filter_status">
                        <option value="todos">-- Todos os Status --</option>
                        <option value="Ativo" <?php echo ($filter_status == 'Ativo') ? 'selected' : ''; ?>>Ativo</option>
                        <option value="Trancado" <?php echo ($filter_status == 'Trancado') ? 'selected' : ''; ?>>Trancado</option>
                        <option value="Concluído" <?php echo ($filter_status == 'Concluído') ? 'selected' : ''; ?>>Concluído</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="filter_nota">Nota Mínima (0 a 10)</label>
                    <input type="number" step="0.1" min="0" max="10" name="filter_nota" id="filter_nota" 
                           placeholder="Ex: 7.0" class="form-control" value="<?php echo htmlspecialchars($filter_nota); ?>">
                </div>
            </div>
            
            <!-- Botões de Ação -->
            <div style="display: flex; gap: 1rem; margin-top: 1.5rem; justify-content: flex-end; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary">
                    <span>⚡</span> Gerar Relatório
                </button>
                
                <button type="submit" formaction="export_csv.php" class="btn btn-success">
                    <span>📥</span> Exportar para CSV
                </button>
                
                <a href="index.php" class="btn btn-secondary">
                    <span>🔄</span> Limpar Filtros
                </a>
            </div>
        </form>
    </div>
</section>


<!-- Resultados do Relatório Customizado -->
<section class="table-container animate-fade-in">
    <div class="table-header-actions">
        <h3>Resultados do Relatório (<?php echo count($report_data); ?> registros encontrados)</h3>
    </div>
    
    <div class="table-responsive">
        <?php if (!empty($report_data)): ?>
            <table>
                <thead>
                    <tr>
                        <?php foreach ($selected_fields as $field): ?>
                            <th><?php echo $fields_map[$field]; ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report_data as $row): ?>
                        <tr>
                            <?php foreach ($selected_fields as $field): ?>
                                <td>
                                    <?php 
                                    $val = $row[$field];
                                    if ($field == 'preco') {
                                        echo 'R$ ' . number_format($val, 2, ',', '.');
                                    } elseif ($field == 'data_matricula') {
                                        echo date('d/m/Y', strtotime($val));
                                    } elseif ($field == 'nota_final') {
                                        echo ($val !== null) ? number_format($val, 1, ',', '.') : '<span style="color: var(--text-muted);">Aguardando</span>';
                                    } elseif ($field == 'status') {
                                        if ($val == 'Ativo') {
                                            echo '<span class="badge badge-success">Ativo</span>';
                                        } elseif ($val == 'Trancado') {
                                            echo '<span class="badge badge-warning">Trancado</span>';
                                        } else {
                                            echo '<span class="badge badge-info">Concluído</span>';
                                        }
                                    } else {
                                        echo htmlspecialchars($val);
                                    }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="padding: 3rem; text-align: center; color: var(--text-muted);">
                <span style="font-size: 2.5rem; display: block; margin-bottom: 1rem;">🔍</span>
                Nenhum registro encontrado para a combinação de filtros selecionada.
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Visualizador do LOG de Triggers (Assunto 2) -->
<section class="card animate-fade-in" style="border-color: rgba(236, 72, 153, 0.15);">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
        <div style="display: flex; align-items: center; gap: 0.8rem;">
            <span style="font-size: 1.5rem;">🛡️</span>
            <div>
                <h3 style="font-size: 1.15rem; font-weight: 600; color: white;">Log de Auditoria em Tempo Real (Triggers)</h3>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.1rem;">Dados inseridos automaticamente pelo banco via TRIGGER de auditoria de matrículas.</p>
            </div>
        </div>
        <a href="matriculas.php" class="btn btn-secondary btn-sm">Simular no CRUD 📝</a>
    </div>
    
    <div class="table-responsive">
        <?php if (!empty($audit_logs)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Hora do Log</th>
                        <th>Aluno</th>
                        <th>Curso</th>
                        <th>Ação de Banco Realizada</th>
                        <th>Usuário DB</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($audit_logs as $log): ?>
                        <tr>
                            <td style="font-size: 0.85rem; color: var(--text-muted);">
                                <?php echo date('d/m/Y H:i:s', strtotime($log['data_hora'])); ?>
                            </td>
                            <td style="font-weight: 500;"><?php echo htmlspecialchars($log['aluno_nome']); ?></td>
                            <td><?php echo htmlspecialchars($log['curso_nome']); ?></td>
                            <td>
                                <span class="badge" style="
                                    background: rgba(236, 72, 153, 0.12);
                                    color: #f472b6;
                                    border-color: rgba(236, 72, 153, 0.2);
                                ">
                                    <?php echo htmlspecialchars($log['acao']); ?>
                                </span>
                            </td>
                            <td style="font-family: monospace; font-size: 0.85rem; color: #38bdf8;">
                                <?php echo htmlspecialchars($log['usuario']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="padding: 2rem; text-align: center; color: var(--text-muted); font-size: 0.9rem;">
                Nenhuma ação de auditoria registrada ainda. Matricule ou cancele matrículas para testar a trigger!
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
require_once 'footer.php';
?>
