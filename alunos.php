<?php
require_once 'db.php';

$active_page = 'alunos';
$page_title = 'EduMetrics - Gerenciar Alunos';
$header_title = 'Cadastro de Alunos';
$header_subtitle = 'Visualize, adicione, edite e remova alunos do sistema escolar.';

$success_msg = null;
$error_msg = null;

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM alunos WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: alunos.php?msg_success=" . urlencode("Aluno excluído com sucesso!"));
        exit;
    } catch (PDOException $e) {
        $error_msg = "Não foi possível excluir o aluno. Talvez ele tenha matrículas ativas. Erro: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $telefone = trim($_POST['telefone']);
    $data_nascimento = trim($_POST['data_nascimento']);
    
    if (empty($nome) || empty($email)) {
        $error_msg = "Nome e Email são campos obrigatórios.";
    } else {
        if ($action == 'create') {
            try {
                $stmt = $pdo->prepare("INSERT INTO alunos (nome, email, telefone, data_nascimento) VALUES (:nome, :email, :telefone, :data_nascimento)");
                $stmt->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':telefone' => $telefone,
                    ':data_nascimento' => empty($data_nascimento) ? null : $data_nascimento
                ]);
                header("Location: alunos.php?msg_success=" . urlencode("Aluno cadastrado com sucesso!"));
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() == '23505') {
                    $error_msg = "O email '{$email}' já está em uso por outro aluno.";
                } else {
                    $error_msg = "Erro ao cadastrar aluno: " . $e->getMessage();
                }
            }
        } elseif ($action == 'update') {
            $id = intval($_POST['id']);
            try {
                $stmt = $pdo->prepare("UPDATE alunos SET nome = :nome, email = :email, telefone = :telefone, data_nascimento = :data_nascimento WHERE id = :id");
                $stmt->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':telefone' => $telefone,
                    ':data_nascimento' => empty($data_nascimento) ? null : $data_nascimento,
                    ':id' => $id
                ]);
                header("Location: alunos.php?msg_success=" . urlencode("Dados do aluno atualizados com sucesso!"));
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() == '23505') {
                    $error_msg = "O email '{$email}' já está em uso por outro aluno.";
                } else {
                    $error_msg = "Erro ao atualizar dados: " . $e->getMessage();
                }
            }
        }
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$query = "SELECT * FROM alunos";
$params = [];

if ($search !== '') {
    $query .= " WHERE nome ILIKE :search OR email ILIKE :search";
    $params[':search'] = '%' . $search . '%';
}
$query .= " ORDER BY nome ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$alunos = $stmt->fetchAll();

$edit_aluno = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM alunos WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_aluno = $stmt->fetch();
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
        <form method="GET" action="alunos.php" style="display: flex; gap: 0.8rem; flex: 1; max-width: 500px;">
            <input type="text" name="search" placeholder="Buscar por nome ou email..." 
                   class="form-control" style="flex: 1;" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-secondary">Buscar 🔍</button>
            <?php if ($search !== ''): ?>
                <a href="alunos.php" class="btn btn-secondary" style="padding: 0.8rem 1rem;">Limpar</a>
            <?php endif; ?>
        </form>
        
        <button onclick="openCreateModal()" class="btn btn-primary">
            <span>➕</span> Novo Aluno
        </button>
    </div>
</section>

<section class="table-container">
    <div class="table-header-actions">
        <h3>Lista de Alunos Registrados (<?php echo count($alunos); ?>)</h3>
    </div>
    
    <div class="table-responsive">
        <?php if (!empty($alunos)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome Completo</th>
                        <th>Email Acadêmico</th>
                        <th>Telefone</th>
                        <th>Data de Nascimento</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alunos as $aluno): ?>
                        <tr>
                            <td style="color: var(--text-muted); font-size: 0.85rem;"><?php echo $aluno['id']; ?></td>
                            <td style="font-weight: 600; color: #ffffff;"><?php echo htmlspecialchars($aluno['nome']); ?></td>
                            <td><?php echo htmlspecialchars($aluno['email']); ?></td>
                            <td><?php echo $aluno['telefone'] ? htmlspecialchars($aluno['telefone']) : '<span style="color: var(--text-muted);">-</span>'; ?></td>
                            <td>
                                <?php echo $aluno['data_nascimento'] ? date('d/m/Y', strtotime($aluno['data_nascimento'])) : '<span style="color: var(--text-muted);">-</span>'; ?>
                            </td>
                            <td style="display: flex; gap: 0.5rem;">
                                <a href="alunos.php?edit=<?php echo $aluno['id']; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-secondary btn-sm">Editar ✏️</a>
                                <a href="alunos.php?delete=<?php echo $aluno['id']; ?>" onclick="return confirm('Deseja realmente excluir este aluno e todas as suas matrículas?')" class="btn btn-danger btn-sm">Excluir 🗑️</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="padding: 3rem; text-align: center; color: var(--text-muted);">
                <span style="font-size: 2.5rem; display: block; margin-bottom: 1rem;">🔍</span>
                Nenhum aluno encontrado para a busca informada.
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal-overlay <?php echo ($edit_aluno !== null) ? 'active' : ''; ?>" id="alunoModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3><?php echo ($edit_aluno !== null) ? 'Editar Cadastro de Aluno' : 'Cadastrar Novo Aluno'; ?></h3>
            <button onclick="closeModal()" style="background: none; border: none; color: var(--text-muted); font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        
        <form method="POST" action="alunos.php">
            <input type="hidden" name="action" value="<?php echo ($edit_aluno !== null) ? 'update' : 'create'; ?>">
            <?php if ($edit_aluno !== null): ?>
                <input type="hidden" name="id" value="<?php echo $edit_aluno['id']; ?>">
            <?php endif; ?>
            
            <div class="modal-body" style="display: flex; flex-direction: column; gap: 1.2rem;">
                <div class="form-group">
                    <label for="nome">Nome Completo *</label>
                    <input type="text" name="nome" id="nome" required class="form-control" placeholder="Ex: Artur Medeiros"
                           value="<?php echo ($edit_aluno !== null) ? htmlspecialchars($edit_aluno['nome']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Acadêmico *</label>
                    <input type="email" name="email" id="email" required class="form-control" placeholder="Ex: artur@faculdade.edu.br"
                           value="<?php echo ($edit_aluno !== null) ? htmlspecialchars($edit_aluno['email']) : ''; ?>">
                </div>
                
                <div class="form-grid" style="margin-bottom: 0;">
                    <div class="form-group">
                        <label for="telefone">Telefone / WhatsApp</label>
                        <input type="text" name="telefone" id="telefone" class="form-control" placeholder="Ex: (98) 98122-3344"
                               value="<?php echo ($edit_aluno !== null) ? htmlspecialchars($edit_aluno['telefone']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="data_nascimento">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" id="data_nascimento" class="form-control"
                               value="<?php echo ($edit_aluno !== null) ? htmlspecialchars($edit_aluno['data_nascimento']) : ''; ?>">
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">
                    <?php echo ($edit_aluno !== null) ? 'Salvar Alterações 💾' : 'Cadastrar Aluno 🚀'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openCreateModal() {
        document.getElementById('alunoModal').classList.add('active');
        document.querySelector('#alunoModal h3').innerText = 'Cadastrar Novo Aluno';
        document.querySelector('#alunoModal input[name="action"]').value = 'create';
        document.querySelector('#alunoModal input[name="nome"]').value = '';
        document.querySelector('#alunoModal input[name="email"]').value = '';
        document.querySelector('#alunoModal input[name="telefone"]').value = '';
        document.querySelector('#alunoModal input[name="data_nascimento"]').value = '';
        if(document.querySelector('#alunoModal input[name="id"]')) {
            document.querySelector('#alunoModal input[name="id"]').remove();
        }
    }
    
    function closeModal() {
        document.getElementById('alunoModal').classList.remove('active');
        const url = new URL(window.location);
        url.searchParams.delete('edit');
        window.history.pushState({}, '', url);
    }
</script>

<?php
require_once 'footer.php';
?>
