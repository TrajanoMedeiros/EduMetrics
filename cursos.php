<?php
require_once 'db.php';

$active_page = 'cursos';
$page_title = 'EduMetrics - Gerenciar Cursos';
$header_title = 'Cadastro de Cursos';
$header_subtitle = 'Visualize, adicione, edite e remova cursos da grade curricular.';

$success_msg = null;
$error_msg = null;

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM cursos WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: cursos.php?msg_success=" . urlencode("Curso excluído com sucesso!"));
        exit;
    } catch (PDOException $e) {
        $error_msg = "Não foi possível excluir o curso. Erro: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $nome = trim($_POST['nome']);
    $descricao = trim($_POST['descricao']);
    $carga_horaria = intval($_POST['carga_horaria']);
    $limite_vagas = intval($_POST['limite_vagas']);
    $preco = floatval(str_replace(',', '.', str_replace('.', '', $_POST['preco'])));
    
    if (empty($nome) || $carga_horaria <= 0 || $limite_vagas <= 0 || $preco < 0) {
        $error_msg = "Todos os campos obrigatórios (*) devem ser preenchidos com valores válidos.";
    } else {
        if ($action == 'create') {
            try {
                $stmt = $pdo->prepare("INSERT INTO cursos (nome, descricao, carga_horaria, limite_vagas, preco) VALUES (:nome, :descricao, :carga_horaria, :limite_vagas, :preco)");
                $stmt->execute([
                    ':nome' => $nome,
                    ':descricao' => $descricao,
                    ':carga_horaria' => $carga_horaria,
                    ':limite_vagas' => $limite_vagas,
                    ':preco' => $preco
                ]);
                header("Location: cursos.php?msg_success=" . urlencode("Curso cadastrado com sucesso!"));
                exit;
            } catch (PDOException $e) {
                $error_msg = "Erro ao cadastrar curso: " . $e->getMessage();
            }
        } elseif ($action == 'update') {
            $id = intval($_POST['id']);
            try {
                $stmt = $pdo->prepare("UPDATE cursos SET nome = :nome, descricao = :descricao, carga_horaria = :carga_horaria, limite_vagas = :limite_vagas, preco = :preco WHERE id = :id");
                $stmt->execute([
                    ':nome' => $nome,
                    ':descricao' => $descricao,
                    ':carga_horaria' => $carga_horaria,
                    ':limite_vagas' => $limite_vagas,
                    ':preco' => $preco,
                    ':id' => $id
                ]);
                header("Location: cursos.php?msg_success=" . urlencode("Dados do curso atualizados com sucesso!"));
                exit;
            } catch (PDOException $e) {
                $error_msg = "Erro ao atualizar dados: " . $e->getMessage();
            }
        }
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$query = "SELECT * FROM cursos";
$params = [];

if ($search !== '') {
    $query .= " WHERE nome ILIKE :search OR descricao ILIKE :search";
    $params[':search'] = '%' . $search . '%';
}
$query .= " ORDER BY nome ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$cursos = $stmt->fetchAll();

$edit_curso = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM cursos WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_curso = $stmt->fetch();
}

require_once 'header.php';
?>

<?php if ($error_msg): ?>
    <div class="alert alert-danger" id="local-error">
        <div class="alert-content">
            <span>⚠️</span>
            <span><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
        <button class="alert-close" onclick="document.getElementById('local-error').remove()">&times;</button>
    </div>
<?php endif; ?>

<section class="card" style="margin-bottom: 2rem; padding: 1.2rem 1.8rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <form method="GET" action="cursos.php" style="display: flex; gap: 0.8rem; flex: 1; max-width: 500px;">
            <input type="text" name="search" placeholder="Buscar por título ou descrição..." 
                   class="form-control" style="flex: 1;" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-secondary">Buscar 🔍</button>
            <?php if ($search !== ''): ?>
                <a href="cursos.php" class="btn btn-secondary" style="padding: 0.8rem 1rem;">Limpar</a>
            <?php endif; ?>
        </form>
        
        <button onclick="openCreateModal()" class="btn btn-primary">
            <span>➕</span> Novo Curso
        </button>
    </div>
</section>

<section class="grid" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
    <?php if (!empty($cursos)): ?>
        <?php foreach ($cursos as $curso): 
            $porcentagem = $curso['limite_vagas'] > 0 ? ($curso['vagas_preenchidas'] / $curso['limite_vagas']) * 100 : 0;
            $bar_color = 'var(--success)';
            if ($porcentagem >= 90) { $bar_color = 'var(--danger)'; }
            elseif ($porcentagem >= 70) { $bar_color = 'var(--warning)'; }
        ?>
            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; position: relative; overflow: hidden;">
                <div style="position: absolute; top: 1.5rem; right: 1.5rem; background: rgba(255,255,255,0.05); color: #818cf8; font-weight: 700; padding: 0.4rem 0.8rem; border-radius: 50px; border: 1px solid var(--border); font-size: 0.9rem;">
                    R$ <?php echo number_format($curso['preco'], 2, ',', '.'); ?>
                </div>

                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 700; color: white; margin-bottom: 0.5rem; padding-right: 6rem; line-height: 1.3;">
                        <?php echo htmlspecialchars($curso['nome']); ?>
                    </h3>
                    <p style="color: var(--text-muted); font-size: 0.88rem; line-height: 1.5; margin-bottom: 1.5rem; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; height: 3.9rem;">
                        <?php echo htmlspecialchars($curso['descricao'] ?: 'Nenhuma descrição detalhada informada.'); ?>
                    </p>
                    
                    <div style="display: flex; gap: 1.5rem; margin-bottom: 1.5rem; border-top: 1px solid var(--border); padding-top: 1rem;">
                        <div>
                            <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); display: block;">Carga Horária</span>
                            <span style="font-weight: 600; color: white; font-size: 0.95rem;">⏱️ <?php echo $curso['carga_horaria']; ?> Horas</span>
                        </div>
                        <div>
                            <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); display: block;">Limite de Vagas</span>
                            <span style="font-weight: 600; color: white; font-size: 0.95rem;">👥 <?php echo $curso['limite_vagas']; ?> Alunos</span>
                        </div>
                    </div>
                </div>

                <div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 0.4rem;">
                        <span style="color: var(--text-muted);">Vagas Preenchidas:</span>
                        <strong style="color: <?php echo $bar_color; ?>;">
                            <?php echo $curso['vagas_preenchidas']; ?> / <?php echo $curso['limite_vagas']; ?> 
                            (<?php echo round($porcentagem, 0); ?>%)
                        </strong>
                    </div>
                    <div style="background: rgba(0,0,0,0.2); height: 8px; border-radius: 50px; overflow: hidden; margin-bottom: 1.5rem; border: 1px solid var(--border);">
                        <div style="background: <?php echo $bar_color; ?>; width: <?php echo min(100, $porcentagem); ?>%; height: 100%; border-radius: 50px;"></div>
                    </div>
                    
                    <div style="display: flex; gap: 0.8rem; border-top: 1px solid var(--border); padding-top: 1.2rem;">
                        <a href="cursos.php?edit=<?php echo $curso['id']; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-secondary btn-sm" style="flex: 1;">Editar ✏️</a>
                        <a href="cursos.php?delete=<?php echo $curso['id']; ?>" onclick="return confirm('ATENÇÃO: Ao excluir o curso, todas as matrículas ativas nele serão removidas permanentemente! Deseja continuar?')" class="btn btn-danger btn-sm">Remover 🗑️</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="grid-column: 1 / -1; padding: 4rem 2rem; text-align: center; color: var(--text-muted);" class="card">
            <span style="font-size: 3rem; display: block; margin-bottom: 1rem;">🔍</span>
            Nenhum curso encontrado no sistema escolar.
        </div>
    <?php endif; ?>
</section>

<div class="modal-overlay <?php echo ($edit_curso !== null) ? 'active' : ''; ?>" id="cursoModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3><?php echo ($edit_curso !== null) ? 'Editar Curso' : 'Cadastrar Novo Curso Acadêmico'; ?></h3>
            <button onclick="closeModal()" style="background: none; border: none; color: var(--text-muted); font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        
        <form method="POST" action="cursos.php">
            <input type="hidden" name="action" value="<?php echo ($edit_curso !== null) ? 'update' : 'create'; ?>">
            <?php if ($edit_curso !== null): ?>
                <input type="hidden" name="id" value="<?php echo $edit_curso['id']; ?>">
            <?php endif; ?>
            
            <div class="modal-body" style="display: flex; flex-direction: column; gap: 1.2rem;">
                <div class="form-group">
                    <label for="nome">Nome do Curso *</label>
                    <input type="text" name="nome" id="nome" required class="form-control" placeholder="Ex: Arquitetura de Banco de Dados"
                           value="<?php echo ($edit_curso !== null) ? htmlspecialchars($edit_curso['nome']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição Detalhada do Curso</label>
                    <textarea name="descricao" id="descricao" rows="3" class="form-control" placeholder="Descreva os assuntos abordados no curso..."><?php echo ($edit_curso !== null) ? htmlspecialchars($edit_curso['descricao']) : ''; ?></textarea>
                </div>
                
                <div class="form-grid" style="margin-bottom: 0;">
                    <div class="form-group">
                        <label for="carga_horaria">Carga Horária (horas) *</label>
                        <input type="number" name="carga_horaria" id="carga_horaria" required min="1" class="form-control" placeholder="Ex: 80"
                               value="<?php echo ($edit_curso !== null) ? $edit_curso['carga_horaria'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="limite_vagas">Limite de Vagas / Capacidade *</label>
                        <input type="number" name="limite_vagas" id="limite_vagas" required min="1" class="form-control" placeholder="Ex: 25"
                               value="<?php echo ($edit_curso !== null) ? $edit_curso['limite_vagas'] : '30'; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="preco">Preço de Investimento (R$) *</label>
                    <input type="text" name="preco" id="preco" required class="form-control" placeholder="Ex: 399,90"
                           value="<?php echo ($edit_curso !== null) ? number_format($edit_curso['preco'], 2, ',', '.') : ''; ?>">
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">
                    <?php echo ($edit_curso !== null) ? 'Atualizar Curso 💾' : 'Criar Curso 🚀'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openCreateModal() {
        document.getElementById('cursoModal').classList.add('active');
        document.querySelector('#cursoModal h3').innerText = 'Cadastrar Novo Curso Acadêmico';
        document.querySelector('#cursoModal input[name="action"]').value = 'create';
        document.querySelector('#cursoModal input[name="nome"]').value = '';
        document.querySelector('#cursoModal textarea[name="descricao"]').value = '';
        document.querySelector('#cursoModal input[name="carga_horaria"]').value = '';
        document.querySelector('#cursoModal input[name="limite_vagas"]').value = '30';
        document.querySelector('#cursoModal input[name="preco"]').value = '';
        if(document.querySelector('#cursoModal input[name="id"]')) {
            document.querySelector('#cursoModal input[name="id"]').remove();
        }
    }
    
    function closeModal() {
        document.getElementById('cursoModal').classList.remove('active');
        const url = new URL(window.location);
        url.searchParams.delete('edit');
        window.history.pushState({}, '', url);
    }
    
    document.getElementById('preco').addEventListener('input', function (e) {
        let value = e.target.value.replace(/\D/g, "");
        value = (value / 100).toFixed(2).replace(".", ",");
        value = value.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        e.target.value = value;
    });
</script>

<?php
require_once 'footer.php';
?>
