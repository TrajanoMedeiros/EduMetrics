-- schema.sql - Configuração do Banco de Dados: Tabelas, Views, Triggers e Carga Inicial

-- -----------------------------------------------------
-- 1. LIMPEZA PREVIA (Para reexecuções seguras)
-- -----------------------------------------------------
DROP VIEW IF EXISTS vw_relatorio_matriculas CASCADE;
DROP VIEW IF EXISTS vw_estatisticas_cursos CASCADE;

DROP TRIGGER IF EXISTS trg_atualiza_vagas_curso ON matriculas CASCADE;
DROP TRIGGER IF EXISTS trg_auditoria_matricula ON matriculas CASCADE;

DROP FUNCTION IF EXISTS fn_atualiza_vagas_curso() CASCADE;
DROP FUNCTION IF EXISTS fn_auditoria_matricula() CASCADE;

DROP TABLE IF EXISTS auditoria_matriculas CASCADE;
DROP TABLE IF EXISTS matriculas CASCADE;
DROP TABLE IF EXISTS cursos CASCADE;
DROP TABLE IF EXISTS alunos CASCADE;

-- -----------------------------------------------------
-- 2. CRIAÇÃO DAS TABELAS
-- -----------------------------------------------------

-- Tabela de Alunos
CREATE TABLE alunos (
    id SERIAL PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    telefone VARCHAR(20),
    data_nascimento DATE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Cursos
CREATE TABLE cursos (
    id SERIAL PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    carga_horaria INTEGER NOT NULL CHECK (carga_horaria > 0),
    limite_vagas INTEGER DEFAULT 30 CHECK (limite_vagas > 0),
    vagas_preenchidas INTEGER DEFAULT 0 CHECK (vagas_preenchidas >= 0),
    preco DECIMAL(10,2) NOT NULL CHECK (preco >= 0)
);

-- Tabela de Matrículas (Relacionamento N:M com atributos)
CREATE TABLE matriculas (
    id SERIAL PRIMARY KEY,
    aluno_id INTEGER REFERENCES alunos(id) ON DELETE CASCADE,
    curso_id INTEGER REFERENCES cursos(id) ON DELETE CASCADE,
    data_matricula DATE DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'Ativo' CHECK (status IN ('Ativo', 'Trancado', 'Concluído')),
    nota_final DECIMAL(4,2) DEFAULT NULL CHECK (nota_final IS NULL OR (nota_final >= 0 AND nota_final <= 10.0)),
    CONSTRAINT unica_matricula_aluno_curso UNIQUE (aluno_id, curso_id)
);

-- Tabela de Auditoria (Logs gerados automaticamente por Trigger)
CREATE TABLE auditoria_matriculas (
    id SERIAL PRIMARY KEY,
    matricula_id INTEGER,
    aluno_nome VARCHAR(100),
    curso_nome VARCHAR(100),
    acao VARCHAR(100) NOT NULL,
    usuario VARCHAR(100) DEFAULT CURRENT_USER,
    data_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------------
-- 3. CRIAÇÃO DAS VIEWS (Assunto 1)
-- -----------------------------------------------------

-- View 1: Relatório Completo de Matrículas (combina dados para simplificar buscas)
CREATE VIEW vw_relatorio_matriculas AS
SELECT 
    m.id AS matricula_id,
    a.id AS aluno_id,
    a.nome AS aluno_nome,
    a.email AS aluno_email,
    c.id AS curso_id,
    c.nome AS curso_nome,
    c.carga_horaria,
    c.preco,
    m.data_matricula,
    m.status,
    m.nota_final
FROM matriculas m
JOIN alunos a ON m.aluno_id = a.id
JOIN cursos c ON m.curso_id = c.id;

-- View 2: Estatísticas de Ocupação e Aproveitamento dos Cursos
CREATE VIEW vw_estatisticas_cursos AS
SELECT 
    c.id AS curso_id,
    c.nome AS curso_nome,
    c.limite_vagas,
    c.vagas_preenchidas,
    CASE 
        WHEN c.limite_vagas > 0 THEN ROUND((c.vagas_preenchidas::numeric / c.limite_vagas::numeric) * 100, 2)
        ELSE 0.00
    END AS percentual_ocupacao,
    COALESCE(ROUND(AVG(m.nota_final), 2), 0.00) AS media_notas
FROM cursos c
LEFT JOIN matriculas m ON c.id = m.curso_id AND m.status = 'Concluído'
GROUP BY c.id, c.nome, c.limite_vagas, c.vagas_preenchidas;

-- -----------------------------------------------------
-- 4. CRIAÇÃO DAS TRIGGER FUNCTIONS & TRIGGERS (Assunto 2)
-- -----------------------------------------------------

-- Trigger 1: Atualização automática de vagas e validação de limite
CREATE OR REPLACE FUNCTION fn_atualiza_vagas_curso()
RETURNS TRIGGER AS $$
DECLARE
    v_limite INTEGER;
    v_preenchidas INTEGER;
BEGIN
    IF (TG_OP = 'INSERT') THEN
        -- Obter limite e ocupação atual
        SELECT limite_vagas, vagas_preenchidas INTO v_limite, v_preenchidas FROM cursos WHERE id = NEW.curso_id;
        
        -- Validar se ultrapassa o limite
        IF (v_preenchidas >= v_limite) THEN
            RAISE EXCEPTION 'Não há vagas disponíveis no curso %! Limite de % vagas atingido.', 
                (SELECT nome FROM cursos WHERE id = NEW.curso_id), v_limite;
        END IF;
        
        -- Atualizar contagem
        UPDATE cursos 
        SET vagas_preenchidas = vagas_preenchidas + 1 
        WHERE id = NEW.curso_id;
        
    ELSIF (TG_OP = 'DELETE') THEN
        UPDATE cursos 
        SET vagas_preenchidas = GREATEST(0, vagas_preenchidas - 1) 
        WHERE id = OLD.curso_id;
        
    ELSIF (TG_OP = 'UPDATE') THEN
        -- Se mudou de curso
        IF (OLD.curso_id <> NEW.curso_id) THEN
            -- Validar vagas no novo curso
            SELECT limite_vagas, vagas_preenchidas INTO v_limite, v_preenchidas FROM cursos WHERE id = NEW.curso_id;
            IF (v_preenchidas >= v_limite) THEN
                RAISE EXCEPTION 'Não há vagas disponíveis no novo curso %! Limite de % vagas atingido.', 
                    (SELECT nome FROM cursos WHERE id = NEW.curso_id), v_limite;
            END IF;
            
            -- Decrementa o antigo
            UPDATE cursos 
            SET vagas_preenchidas = GREATEST(0, vagas_preenchidas - 1) 
            WHERE id = OLD.curso_id;
            
            -- Incrementa o novo
            UPDATE cursos 
            SET vagas_preenchidas = vagas_preenchidas + 1 
            WHERE id = NEW.curso_id;
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_atualiza_vagas_curso
AFTER INSERT OR UPDATE OR DELETE ON matriculas
FOR EACH ROW EXECUTE FUNCTION fn_atualiza_vagas_curso();


-- Trigger 2: Auditoria automática das matrículas (Histórico de Ações)
CREATE OR REPLACE FUNCTION fn_auditoria_matricula()
RETURNS TRIGGER AS $$
DECLARE
    v_aluno_nome VARCHAR(100);
    v_curso_nome VARCHAR(100);
BEGIN
    IF (TG_OP = 'INSERT') THEN
        SELECT nome INTO v_aluno_nome FROM alunos WHERE id = NEW.aluno_id;
        SELECT nome INTO v_curso_nome FROM cursos WHERE id = NEW.curso_id;
        
        INSERT INTO auditoria_matriculas (matricula_id, aluno_nome, curso_nome, acao)
        VALUES (NEW.id, v_aluno_nome, v_curso_nome, 'MATRÍCULA EFETIVADA');
        
    ELSIF (TG_OP = 'DELETE') THEN
        SELECT nome INTO v_aluno_nome FROM alunos WHERE id = OLD.aluno_id;
        SELECT nome INTO v_curso_nome FROM cursos WHERE id = OLD.curso_id;
        
        INSERT INTO auditoria_matriculas (matricula_id, aluno_nome, curso_nome, acao)
        VALUES (OLD.id, v_aluno_nome, v_curso_nome, 'MATRÍCULA CANCELADA');
        
    ELSIF (TG_OP = 'UPDATE') THEN
        SELECT nome INTO v_aluno_nome FROM alunos WHERE id = NEW.aluno_id;
        SELECT nome INTO v_curso_nome FROM cursos WHERE id = NEW.curso_id;
        
        -- Detectar se a alteração foi a nota final ou status
        IF (OLD.nota_final IS DISTINCT FROM NEW.nota_final AND OLD.status IS DISTINCT FROM NEW.status) THEN
            INSERT INTO auditoria_matriculas (matricula_id, aluno_nome, curso_nome, acao)
            VALUES (NEW.id, v_aluno_nome, v_curso_nome, 'NOTA E STATUS ATUALIZADOS (Nota: ' || COALESCE(NEW.nota_final::text, 'S/N') || ', Status: ' || NEW.status || ')');
        ELSIF (OLD.nota_final IS DISTINCT FROM NEW.nota_final) THEN
            INSERT INTO auditoria_matriculas (matricula_id, aluno_nome, curso_nome, acao)
            VALUES (NEW.id, v_aluno_nome, v_curso_nome, 'LANÇAMENTO DE NOTA: ' || COALESCE(NEW.nota_final::text, 'Nenhuma'));
        ELSIF (OLD.status IS DISTINCT FROM NEW.status) THEN
            INSERT INTO auditoria_matriculas (matricula_id, aluno_nome, curso_nome, acao)
            VALUES (NEW.id, v_aluno_nome, v_curso_nome, 'STATUS ALTERADO PARA: ' || NEW.status);
        ELSE
            INSERT INTO auditoria_matriculas (matricula_id, aluno_nome, curso_nome, acao)
            VALUES (NEW.id, v_aluno_nome, v_curso_nome, 'DADOS GERAIS ATUALIZADOS');
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_auditoria_matricula
AFTER INSERT OR UPDATE OR DELETE ON matriculas
FOR EACH ROW EXECUTE FUNCTION fn_auditoria_matricula();

-- -----------------------------------------------------
-- 5. CARGA DE DADOS INICIAIS (SEED DATA)
-- -----------------------------------------------------

-- Inserindo Cursos de Tecnologia
INSERT INTO cursos (nome, descricao, carga_horaria, limite_vagas, preco) VALUES
('Desenvolvimento Web Full Stack', 'Aprenda HTML, CSS, JavaScript, PHP, Node e PostgreSQL na prática para criar projetos completos.', 120, 25, 499.90),
('Arquitetura de Banco de Dados', 'Tudo sobre modelagem, SQL avançado, Views, Triggers, Procedures e otimização em PostgreSQL.', 80, 20, 399.00),
('Desenvolvimento Mobile com Flutter', 'Crie aplicativos nativos modernos para Android e iOS utilizando o framework do Google.', 90, 15, 450.00),
('Introdução à Inteligência Artificial', 'Conceitos básicos de Machine Learning, Deep Learning e análise de dados utilizando Python.', 60, 30, 299.90),
('UX/UI Design Moderno', 'Princípios de design de interface, criação de wireframes, protótipos interativos no Figma e testes de usabilidade.', 45, 15, 250.00);

-- Inserindo Alunos
INSERT INTO alunos (nome, email, telefone, data_nascimento) VALUES
('Artur Medeiros', 'artur.medeiros@faculdade.edu.br', '(98) 98122-3344', '2001-05-15'),
('Camila Silva', 'camila.silva@faculdade.edu.br', '(98) 98877-6655', '1999-10-22'),
('Bruno Fonseca', 'bruno.fonseca@faculdade.edu.br', '(98) 99111-2233', '2003-02-28'),
('Mariana Rocha', 'mariana.rocha@faculdade.edu.br', '(98) 98744-5566', '2000-08-09'),
('Guilherme Santos', 'guilherme.santos@faculdade.edu.br', '(98) 99988-7766', '2002-12-01');

-- Matrículas Iniciais (Isso vai acionar os triggers criados!)
-- Artur em Dev Web e Banco de Dados
INSERT INTO matriculas (aluno_id, curso_id, status, nota_final) VALUES
(1, 1, 'Ativo', NULL),
(1, 2, 'Concluído', 9.5);

-- Camila em Dev Web e Mobile
INSERT INTO matriculas (aluno_id, curso_id, status, nota_final) VALUES
(2, 1, 'Ativo', NULL),
(2, 3, 'Concluído', 8.8);

-- Bruno em Banco de Dados
INSERT INTO matriculas (aluno_id, curso_id, status, nota_final) VALUES
(3, 2, 'Ativo', NULL);

-- Mariana em Mobile
INSERT INTO matriculas (aluno_id, curso_id, status, nota_final) VALUES
(4, 3, 'Ativo', NULL);

-- Guilherme em IA
INSERT INTO matriculas (aluno_id, curso_id, status, nota_final) VALUES
(5, 4, 'Ativo', NULL);
