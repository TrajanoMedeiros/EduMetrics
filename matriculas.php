<?php
require_once 'db.php';

$active_page = 'matriculas';
$page_title = 'EduMetrics - Matrículas & Triggers';
$header_title = 'Gerenciador de Matrículas';
$header_subtitle = 'Cadastre matrículas, defina notas e veja os Triggers de lotação e auditoria em ação!';

$success_msg = null;
$error_msg = null;

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM matriculas WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: matriculas.php?msg_success=" . urlencode("Matrícula cancelada com sucesso! As vagas do curso foram liberadas."));
        exit;
    } catch (PDOException $e) {
        $error_msg = "Erro ao cancelar matrícula: " . $e->getMessage();
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action == 'create') {
        $aluno_id = intval($_POST['aluno_id']);
        $curso_id = intval($_POST['curso_id']);
        
        if ($aluno_id <= 0 || $curso_id <= 0) {
            $error_msg = "Selecione o Aluno e o Curso corretamente.";
        } else {
            try {

                $stmt = $pdo->prepare("INSERT INTO matriculas (aluno_id, curso_id, status) VALUES (:aluno_id, :curso_id, 'Ativo')");
                $stmt->execute([
                    ':aluno_id' => $aluno_id,
                    ':curso_id' => $curso_id
                ]);
                header("Location: matriculas.php?msg_success=" . urlencode("Matrícula efetivada com sucesso! Vaga contabilizada via TRIGGER."));
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() == 'P0001') {
                    $msg = $e->getMessage();
                    if (strpos($msg, 'CONTEXT:') !== false) {
                        $msg = substr($msg, 0, strpos($msg, 'CONTEXT:'));
                    }
                    $error_msg = "🚨 ERRO DE BANCO DE DADOS (TRIGGER): " . str_replace("SQLSTATE[P0001]: Raise exception: 7 ", "", $msg);
                } elseif ($e->getCode() == '23505') {
                    $error_msg = "⚠️ O aluno selecionado já está matriculado neste curso!";
                } else {
                    $error_msg = "Erro geral de banco de dados: " . $e->getMessage();
                }
            }
        }
    } elseif ($action == 'update') {
        $id = intval($_POST['id']);
        $status = $_POST['status'];
        $nota_final = $_POST['nota_final'] !== '' ? floatval(str_replace(',', '.', $_POST['nota_final'])) : null;
        
        try {
            $stmt = $pdo->prepare("UPDATE matriculas SET status = :status, nota_final = :nota_final WHERE id = :id");
            $stmt->execute([
                ':status' => $status,
                ':nota_final' => $nota_final,
                ':id' => $id
            ]);
            header("Location: matriculas.php?msg_success=" . urlencode("Dados da matrícula atualizados e auditados via TRIGGER."));
            exit;
        } catch (PDOException $e) {
            $error_msg = "Erro ao atualizar matrícula: " . $e->getMessage();
        }
    }
}

$alunos_lista = $pdo->query("SELECT id, nome FROM alunos ORDER BY nome ASC")->fetchAll();
$cursos_lista = $pdo->query("SELECT id, nome, limite_vagas, vagas_preenchidas FROM cursos ORDER BY nome ASC")->fetchAll();

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$query = "SELECT * FROM vw_relatorio_matriculas";
$params = [];

if ($search !== '') {
    $query .= " WHERE aluno_nome ILIKE :search OR curso_nome ILIKE :search";
    $params[':search'] = '%' . $search . '%';
}
$query .= " ORDER BY data_matricula DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$matriculas = $stmt->fetchAll();

$edit_matricula = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM vw_relatorio_matriculas WHERE matricula_id = ?");
    $stmt->execute([$edit_id]);
    $edit_matricula = $stmt->fetch();
}

require_once 'header.php';
?>

<!-- Alertas Internos -->
<?php if ($error_msg): ?>
    <div class="alert alert-danger animate-fade-in" id="local-error" style="border-left: 5px solid var(--danger);">
        <div class="alert-content">
            <span style="font-size: 1.3rem;">🚨</span>
            <span style="font-weight: 500;"><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
        <button class="alert-close" onclick="document.getElementById('local-error').remove()">&times;</button>
    </div>
<?php endif; ?>

<!-- Painel Informativo sobre as TRIGGERS para Apresentação -->
<section class="card animate-fade-in" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(236, 72, 153, 0.05) 100%); border-color: rgba(99, 102, 241, 0.2); margin-bottom: 2rem; padding: 1.5rem 2rem;">
    <h3 style="margin-top: 0; margin-bottom: 0.5rem; font-size: 1.15rem; color: #818cf8; display: flex; align-items: center; gap: 0.5rem;">
        💡 Guia de Apresentação das Triggers (Para o Professor)
    </h3>
    <p style="color: var(--text-muted); font-size: 0.92rem; line-height: 1.6; margin: 0;">
        1. <strong>Validador de Vagas:</strong> Tente matricular um aluno num curso que atingiu o limite de vagas. A trigger <code>trg_atualiza_vagas_curso</code> abortará a transação automaticamente disparando um alerta vermelho na tela!<br>
        2. <strong>Histórico de Auditoria:</strong> Faça alterações de nota ou status. Qualquer alteração cria instantaneamente um registro na tabela de auditoria que você vê na tela inicial do sistema.
    </p>
</section>

<!-- Barra de Ações (Filtro + Botão Nova Matrícula) -->
<section class="card animate-fade-in" style="margin-bottom: 2rem; padding: 1.2rem 1.8rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <form method="GET" action="matriculas.php" style="display: flex; gap: 0.8rem; flex: 1; max-width: 500px;">
            <input type="text" name="search" placeholder="Buscar aluno ou curso matriculado..." 
                   class="form-control" style="flex: 1;" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-secondary">Buscar 🔍</button>
            <?php if ($search !== ''): ?>
                <a href="matriculas.php" class="btn btn-secondary" style="padding: 0.8rem 1rem;">Limpar</a>
            <?php endif; ?>
        </form>
        
        <button onclick="openCreateModal()" class="btn btn-primary">
            <span>➕</span> Nova Matrícula
        </button>
    </div>
</section>

<!-- Tabela de Matrículas (Query via VIEW) -->
<section class="table-container animate-fade-in">
    <div class="table-header-actions">
        <h3>Matrículas Acadêmicas Ativas (Carregado via VIEW <code>vw_relatorio_matriculas</code>)</h3>
    </div>
    
    <div class="table-responsive">
        <?php if (!empty($matriculas)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Aluno</th>
                        <th>Curso Selecionado</th>
                        <th>Data Matrícula</th>
                        <th>Preço Curso</th>
                        <th>Status</th>
                        <th>Nota Final</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matriculas as $mat): ?>
                        <tr>
                            <td style="color: var(--text-muted); font-size: 0.85rem;"><?php echo $mat['matricula_id']; ?></td>
                            <td style="font-weight: 600; color: white;"><?php echo htmlspecialchars($mat['aluno_nome']); ?></td>
                            <td style="color: #c084fc;"><?php echo htmlspecialchars($mat['curso_nome']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($mat['data_matricula'])); ?></td>
                            <td>R$ <?php echo number_format($mat['preco'], 2, ',', '.'); ?></td>
                            <td>
                                <?php 
                                $status = $mat['status'];
                                if ($status == 'Ativo') {
                                    echo '<span class="badge badge-success">Ativo</span>';
                                } elseif ($status == 'Trancado') {
                                    echo '<span class="badge badge-warning">Trancado</span>';
                                } else {
                                    echo '<span class="badge badge-info">Concluído</span>';
                                }
                                ?>
                            </td>
                            <td style="font-weight: 700;">
                                <?php echo ($mat['nota_final'] !== null) ? number_format($mat['nota_final'], 1, ',', '.') : '<span style="color: var(--text-muted); font-weight: normal; font-size: 0.85rem;">Pendente</span>'; ?>
                            </td>
                            <td style="display: flex; gap: 0.5rem;">
                                <a href="matriculas.php?edit=<?php echo $mat['matricula_id']; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-secondary btn-sm">Nota/Status ✏️</a>
                                <a href="matriculas.php?delete=<?php echo $mat['matricula_id']; ?>" onclick="return confirm('Deseja realmente cancelar esta matrícula? Essa ação acionará os triggers de atualização de vagas e auditoria.')" class="btn btn-danger btn-sm">Cancelar 🗑️</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="padding: 3rem; text-align: center; color: var(--text-muted);">
                <span style="font-size: 2.5rem; display: block; margin-bottom: 1rem;">🔍</span>
                Nenhuma matrícula acadêmica encontrada.
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- MODAL CADASTRAR NOVA MATRÍCULA -->
<div class="modal-overlay" id="createMatriculaModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Efetivar Nova Matrícula Acadêmica</h3>
            <button onclick="closeCreateModal()" style="background: none; border: none; color: var(--text-muted); font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        
        <form method="POST" action="matriculas.php">
            <input type="hidden" name="action" value="create">
            
            <div class="modal-body" style="display: flex; flex-direction: column; gap: 1.2rem;">
                <div class="form-group">
                    <label for="aluno_id">Selecione o Aluno *</label>
                    <select name="aluno_id" id="aluno_id" required>
                        <option value="">-- Selecione o Aluno --</option>
                        <?php foreach ($alunos_lista as $a): ?>
                            <option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="curso_id">Selecione o Curso de Interesse *</label>
                    <select name="curso_id" id="curso_id" required>
                        <option value="">-- Selecione o Curso --</option>
                        <?php foreach ($cursos_lista as $c): 
                            $restantes = $c['limite_vagas'] - $c['vagas_preenchidas'];
                        ?>
                            <option value="<?php echo $c['id']; ?>">
                                <?php echo htmlspecialchars($c['nome']); ?> 
                                (Restam <?php echo $restantes; ?> vagas de <?php echo $c['limite_vagas']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.5rem; line-height: 1.5;">
                    💡 Ao clicar em Efetivar, o banco de dados executará o trigger de vagas <code>trg_atualiza_vagas_curso</code>. Se o curso estiver sem vagas, o sistema impedirá o cadastro e exibirá o erro na tela.
                </p>
            </div>
            
            <div class="modal-footer">
                <button type="button" onclick="closeCreateModal()" class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">Efetivar Matrícula 🚀</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDITAR NOTA OU STATUS DA MATRÍCULA -->
<div class="modal-overlay <?php echo ($edit_matricula !== null) ? 'active' : ''; ?>" id="editMatriculaModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Lançar Nota / Editar Matrícula</h3>
            <button onclick="closeEditModal()" style="background: none; border: none; color: var(--text-muted); font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        
        <form method="POST" action="matriculas.php">
            <input type="hidden" name="action" value="update">
            <?php if ($edit_matricula !== null): ?>
                <input type="hidden" name="id" value="<?php echo $edit_matricula['matricula_id']; ?>">
            <?php endif; ?>
            
            <div class="modal-body" style="display: flex; flex-direction: column; gap: 1.2rem;">
                <div class="form-group">
                    <label style="color: var(--text-muted);">Aluno</label>
                    <div style="font-size: 1.1rem; font-weight: 600; color: white;">
                        <?php echo ($edit_matricula !== null) ? htmlspecialchars($edit_matricula['aluno_nome']) : ''; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label style="color: var(--text-muted);">Curso</label>
                    <div style="font-size: 1rem; color: #c084fc;">
                        <?php echo ($edit_matricula !== null) ? htmlspecialchars($edit_matricula['curso_nome']) : ''; ?>
                    </div>
                </div>
                
                <div class="form-grid" style="margin-bottom: 0;">
                    <div class="form-group">
                        <label for="status">Situação / Status *</label>
                        <select name="status" id="status" required>
                            <option value="Ativo" <?php echo ($edit_matricula !== null && $edit_matricula['status'] == 'Ativo') ? 'selected' : ''; ?>>Ativo</option>
                            <option value="Trancado" <?php echo ($edit_matricula !== null && $edit_matricula['status'] == 'Trancado') ? 'selected' : ''; ?>>Trancado</option>
                            <option value="Concluído" <?php echo ($edit_matricula !== null && $edit_matricula['status'] == 'Concluído') ? 'selected' : ''; ?>>Concluído</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="nota_final">Nota Final (0.0 a 10.0)</label>
                        <input type="number" step="0.1" min="0" max="10" name="nota_final" id="nota_final" class="form-control" placeholder="Ex: 8.5"
                               value="<?php echo ($edit_matricula !== null && $edit_matricula['nota_final'] !== null) ? htmlspecialchars($edit_matricula['nota_final']) : ''; ?>">
                    </div>
                </div>
                
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.5rem; line-height: 1.5;">
                    💡 Alterações na nota ou no status serão registradas automaticamente na tabela de auditoria pela trigger <code>trg_auditoria_matricula</code>.
                </p>
            </div>
            
            <div class="modal-footer">
                <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar Alterações 💾</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openCreateModal() {
        document.getElementById('createMatriculaModal').classList.add('active');
    }
    
    function closeCreateModal() {
        document.getElementById('createMatriculaModal').classList.remove('active');
    }
    
    function closeEditModal() {
        document.getElementById('editMatriculaModal').classList.remove('active');
        const url = new URL(window.location);
        url.searchParams.delete('edit');
        window.history.pushState({}, '', url);
    }
</script>

<?php
require_once 'footer.php';
?>
