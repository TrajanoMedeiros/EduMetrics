<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['fields'])) {
    
    $selected_fields = $_POST['fields'];
    $filter_curso = isset($_POST['filter_curso']) ? $_POST['filter_curso'] : 'todos';
    $filter_status = isset($_POST['filter_status']) ? $_POST['filter_status'] : 'todos';
    $filter_nota = isset($_POST['filter_nota']) ? $_POST['filter_nota'] : '';

    $fields_map = [
        'aluno_nome' => 'Nome do Aluno',
        'aluno_email' => 'Email',
        'curso_nome' => 'Curso',
        'carga_horaria' => 'Carga Horaria (h)',
        'preco' => 'Preco (R$)',
        'data_matricula' => 'Data Matricula',
        'status' => 'Status',
        'nota_final' => 'Nota Final'
    ];

    $valid_fields = array_intersect($selected_fields, array_keys($fields_map));
    if (empty($valid_fields)) {
        $valid_fields = ['aluno_nome', 'curso_nome', 'status'];
    }

    $select_part = implode(', ', $valid_fields);
    $query = "SELECT $select_part FROM vw_relatorio_matriculas WHERE 1=1";
    $params = [];

    if ($filter_curso !== 'todos') {
        $query .= " AND curso_id = :curso_id";
        $params[':curso_id'] = $filter_curso;
    }
    if ($filter_status !== 'todos') {
        $query .= " AND status = :status";
        $params[':status'] = $filter_status;
    }
    if ($filter_nota !== '') {
        $query .= " AND nota_final >= :nota_minima";
        $params[':nota_minima'] = floatval($filter_nota);
    }

    $query .= " ORDER BY aluno_nome ASC";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll();

        $filename = "relatorio_edumetrics_" . date('Ymd_His') . ".csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        $header_row = [];
        foreach ($valid_fields as $field) {
            $header_row[] = $fields_map[$field];
        }
        fputcsv($output, $header_row, ';');

        foreach ($results as $row) {
            $csv_row = [];
            foreach ($valid_fields as $field) {
                $val = $row[$field];
                
                if ($field == 'preco') {
                    $csv_row[] = number_format($val, 2, ',', '');
                } elseif ($field == 'data_matricula') {
                    $csv_row[] = date('d/m/Y', strtotime($val));
                } elseif ($field == 'nota_final') {
                    $csv_row[] = ($val !== null) ? number_format($val, 1, ',', '') : 'N/A';
                } else {
                    $csv_row[] = $val;
                }
            }
            fputcsv($output, $csv_row, ';');
        }

        fclose($output);
        exit;

    } catch (PDOException $e) {
        header("Location: index.php?msg_error=" . urlencode("Erro ao exportar CSV: " . $e->getMessage()));
        exit;
    }
} else {
    header("Location: index.php?msg_error=" . urlencode("Selecione pelo menos um campo para exportação."));
    exit;
}
?>
