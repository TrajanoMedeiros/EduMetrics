<?php
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'EduMetrics - Gestão Escolar'; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="layout">
        <aside class="sidebar">
            <div class="logo-container">
                <div class="logo-icon">📊</div>
                <div class="logo-text">EduMetrics</div>
            </div>
            
            <ul class="nav-links">
                <li class="nav-link <?php echo ($active_page == 'dashboard') ? 'active' : ''; ?>">
                    <a href="index.php">
                        <span class="nav-icon">🏠</span>
                        <span>Dashboard & Relatórios</span>
                    </a>
                </li>
                <li class="nav-link <?php echo ($active_page == 'alunos') ? 'active' : ''; ?>">
                    <a href="alunos.php">
                        <span class="nav-icon">👨‍🎓</span>
                        <span>Alunos (CRUD)</span>
                    </a>
                </li>
                <li class="nav-link <?php echo ($active_page == 'cursos') ? 'active' : ''; ?>">
                    <a href="cursos.php">
                        <span class="nav-icon">📚</span>
                        <span>Cursos (CRUD)</span>
                    </a>
                </li>
                <li class="nav-link <?php echo ($active_page == 'matriculas') ? 'active' : ''; ?>">
                    <a href="matriculas.php">
                        <span class="nav-icon">📝</span>
                        <span>Matrículas (Triggers)</span>
                    </a>
                </li>
                <li class="nav-link <?php echo ($active_page == 'import') ? 'active' : ''; ?>">
                    <a href="import_csv.php">
                        <span class="nav-icon">📤</span>
                        <span>Importar CSV</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                <p>EduMetrics &copy; 2026</p>
                <p style="font-size: 0.75rem; margin-top: 0.2rem; color: #818cf8; font-weight: 500;">Faculdade - Banco de Dados II</p>
            </div>
        </aside>

        <main class="main-content">
            <header class="page-header">
                <div class="page-title">
                    <h1><?php echo isset($header_title) ? $header_title : 'Dashboard'; ?></h1>
                    <p><?php echo isset($header_subtitle) ? $header_subtitle : 'Visão geral do sistema e relatórios customizados.'; ?></p>
                </div>
                <div class="user-profile" style="display: flex; align-items: center; gap: 0.8rem; background: rgba(255,255,255,0.03); border: 1px solid var(--border); padding: 0.5rem 1rem; border-radius: 50px;">
                    <span style="font-size: 1.2rem;">👤</span>
                    <div style="text-align: left;">
                        <div style="font-size: 0.85rem; font-weight: 600; color: white;">Apresentador</div>
                        <div style="font-size: 0.75rem; color: var(--text-muted);">Estudante</div>
                    </div>
                </div>
            </header>
            
            <?php if (isset($_GET['msg_success'])): ?>
                <div class="alert alert-success" id="global-alert-success">
                    <div class="alert-content">
                        <span>🎉</span>
                        <span><?php echo htmlspecialchars($_GET['msg_success']); ?></span>
                    </div>
                    <button class="alert-close" onclick="document.getElementById('global-alert-success').remove()">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg_error'])): ?>
                <div class="alert alert-danger" id="global-alert-danger">
                    <div class="alert-content">
                        <span>⚠️</span>
                        <span><?php echo htmlspecialchars($_GET['msg_error']); ?></span>
                    </div>
                    <button class="alert-close" onclick="document.getElementById('global-alert-danger').remove()">&times;</button>
                </div>
            <?php endif; ?>
