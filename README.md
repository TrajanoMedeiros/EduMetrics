# EduMetrics - Gestão Escolar & Relatórios Interativos

Este é um projeto acadêmico de **Banco de Dados II** desenvolvido em **PHP** e **PostgreSQL**. O sistema foca em demonstrar o uso prático de conceitos avançados de bancos de dados relacionais, como **Views**, **Triggers (Gatilhos)**, e **Transações**, junto com recursos de manipulação de dados, como geração e importação/exportação de arquivos CSV.

---

## 🎨 Recursos do Sistema

1. **Dashboard de Estatísticas:** Visão geral da quantidade de alunos, cursos, matrículas e médias gerais com widgets com design moderno e elegante.
2. **Geração de Relatórios Interativos (Pesquisa Customizada):** Escolha interativa de quais campos devem aparecer no relatório, com múltiplos filtros.
3. **Exportação e Importação de CSV:**
   - Permite baixar qualquer relatório personalizado no formato Excel/CSV.
   - Permite carregar alunos em lote via upload de arquivo CSV com transações SQL para garantir a integridade dos dados.
4. **CRUD Completo:**
   - **Alunos:** Cadastro, edição, listagem e remoção.
   - **Cursos:** Controle de vagas com progresso gráfico da lotação.
   - **Matrículas:** Vinculação de alunos a cursos com lançamento de notas.

---

## 🏛️ Assuntos de Banco de Dados Aplicados (Apresentação)

### 1. Views (Visões)
O sistema utiliza duas views para simplificar buscas complexas e isolar a lógica de negócios da aplicação PHP:
* `vw_relatorio_matriculas`: Combina dados de Alunos, Cursos e Matrículas em uma única tabela virtual.
* `vw_estatisticas_cursos`: Agrupa matrículas para calcular o percentual de ocupação de cada curso e a média de notas dos alunos concluídos.

### 2. Triggers (Gatilhos)
Foram criados dois gatilhos em nível de banco de dados para automação e validação:
* `trg_atualiza_vagas_curso` (Automação de Ocupação & Validador de Limites):
  * Incrementa/decrementa automaticamente as vagas ocupadas na tabela `cursos` a cada alteração em `matriculas`.
  * **Regra de Negócio Crítica:** Se o número de matriculados atingir o `limite_vagas` do curso, a trigger interrompe a transação lançando uma exceção (`RAISE EXCEPTION`), impedindo que o aluno seja matriculado. O PHP captura a mensagem lançada pelo banco e a exibe em um painel de alerta.
* `trg_auditoria_matricula` (Logs de Auditoria em Tempo Real):
  * Salva automaticamente um histórico detalhado na tabela `auditoria_matriculas` a cada inserção, remoção ou alteração de notas/situações de matrículas. O log pode ser acompanhado na tela inicial do sistema.

### 3. Transações SQL (Integridade)
Ao importar dados em lote via arquivo CSV em `import_csv.php`, o PHP gerencia uma transação (`BEGIN TRANSACTION`, `COMMIT`, `ROLLBACK`) para garantir que dados inconsistentes não danifiquem o banco de dados.

---

## 🚀 Como Executar o Projeto na sua Máquina

### Passo 1: Instalar o Driver PostgreSQL no PHP (Obrigatório)
Como verificado, o driver PostgreSQL (`pdo_pgsql`) pode não estar ativo por padrão no seu terminal Linux. Instale-o com o comando a seguir:
```bash
sudo apt-get update
sudo apt-get install -y php-pgsql php8.3-pgsql
```

### Passo 2: Inicializar o Servidor Embutido do PHP
O projeto se conecta automaticamente na porta `5438` (o banco rodando no contêiner do seu trabalho em Java).
Para iniciar a aplicação PHP, navegue até a pasta deste projeto e execute o servidor do PHP em uma porta livre (como `8081`, já que a `8000` está ocupada):
```bash
php -S localhost:8081
```

### Passo 3: Executar a Configuração Automática do Banco
1. Abra o navegador em: [http://localhost:8081](http://localhost:8081)
2. Você será automaticamente direcionado para o painel de **Setup** do Banco de Dados.
3. Clique em **"Executar Configuração do Banco ⚡"**. O script executará o arquivo `schema.sql`, criando as tabelas, carregando as views, ativando as triggers e inserindo dados de testes iniciais.
4. Pronto! O projeto está 100% configurado para a sua apresentação.
