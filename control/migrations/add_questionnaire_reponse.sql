-- Module questionnaire / réponse (orientation vers un spécialiste, avec IA)
-- À exécuter une fois dans phpMyAdmin : base web_app, onglet SQL, coller, Exécuter.
-- Peut être relancé sans risque.

ALTER TABLE user ADD COLUMN IF NOT EXISTS specialty VARCHAR(100) NULL;

CREATE TABLE IF NOT EXISTS questionnaire (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    question_id      INT          NOT NULL,
    question_text    VARCHAR(255) NOT NULL,
    option_text      VARCHAR(255) NOT NULL,
    specialty        VARCHAR(100) NULL,
    weight           INT          NOT NULL DEFAULT 0,
    next_question_id INT          NULL,
    generated_by     VARCHAR(10)  NOT NULL DEFAULT 'manual',
    owner_user_id    INT          NULL
);

-- Pour une base qui avait déjà l'ancienne table questionnaire
ALTER TABLE questionnaire
    ADD COLUMN IF NOT EXISTS generated_by VARCHAR(10) NOT NULL DEFAULT 'manual',
    ADD COLUMN IF NOT EXISTS owner_user_id INT NULL;

CREATE TABLE IF NOT EXISTS response (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT          NOT NULL,
    question_id      INT          NOT NULL,
    answer_text      VARCHAR(255) NOT NULL,
    questionnaire_id INT          NULL,
    FOREIGN KEY (user_id) REFERENCES user(id_user) ON DELETE CASCADE,
    FOREIGN KEY (questionnaire_id) REFERENCES questionnaire(id) ON DELETE SET NULL,
    UNIQUE (user_id, question_id)
);

-- Questions de départ (en français). INSERT IGNORE : si une ligne existe déjà, elle est ignorée.
INSERT IGNORE INTO questionnaire
    (id, question_id, question_text, option_text, specialty, weight, next_question_id, generated_by)
VALUES
(1, 1, 'Qu''est-ce qui vous préoccupe le plus ces derniers temps ?', 'Tristesse constante', 'Psychiatre', 3, 2, 'manual'),
(2, 1, 'Qu''est-ce qui vous préoccupe le plus ces derniers temps ?', 'Crises de panique ou inquiétude', 'Psychothérapeute', 3, 3, 'manual'),
(3, 2, 'Prenez-vous encore plaisir aux choses que vous aimiez faire ?', 'Oui', 'Psychiatre', 0, 5, 'manual'),
(4, 2, 'Prenez-vous encore plaisir aux choses que vous aimiez faire ?', 'Non', 'Psychiatre', 2, 5, 'manual'),
(5, 3, 'Les crises de panique surviennent-elles dans des endroits bondés ?', 'Oui', 'Psychothérapeute', 2, 5, 'manual'),
(6, 3, 'Les crises de panique surviennent-elles dans des endroits bondés ?', 'Non', 'Psychologue', 1, 5, 'manual'),
(7, 5, 'Avez-vous des difficultés à dormir ?', 'Oui', 'Spécialiste du sommeil', 2, NULL, 'manual'),
(8, 5, 'Avez-vous des difficultés à dormir ?', 'Non', NULL, 0, NULL, 'manual'),
(10, 1, 'Qu''est-ce qui vous préoccupe le plus ces derniers temps ?', 'Difficultés à dormir', 'Spécialiste du sommeil', 3, 6, 'manual'),
(11, 1, 'Qu''est-ce qui vous préoccupe le plus ces derniers temps ?', 'Difficulté après un événement douloureux', 'Spécialiste du trauma', 3, 4, 'manual'),
(12, 1, 'Qu''est-ce qui vous préoccupe le plus ces derniers temps ?', 'Stress au travail ou dans les études', 'Psychologue', 3, 7, 'manual'),
(13, 4, 'Revivez-vous l''événement à travers des flashbacks ou des cauchemars ?', 'Oui, souvent', 'Spécialiste du trauma', 3, 7, 'manual'),
(14, 4, 'Revivez-vous l''événement à travers des flashbacks ou des cauchemars ?', 'Parfois', 'Spécialiste du trauma', 1, 7, 'manual'),
(15, 4, 'Revivez-vous l''événement à travers des flashbacks ou des cauchemars ?', 'Non', NULL, 0, 7, 'manual'),
(16, 6, 'Comment décririez-vous votre sommeil ?', 'Je n''arrive pas du tout à m''endormir', 'Spécialiste du sommeil', 4, 7, 'manual'),
(17, 6, 'Comment décririez-vous votre sommeil ?', 'Je me réveille souvent', 'Spécialiste du sommeil', 2, 7, 'manual'),
(18, 6, 'Comment décririez-vous votre sommeil ?', 'Mon sommeil est bon', NULL, 0, 7, 'manual'),
(19, 7, 'Cela affecte-t-il votre travail ou vos études ?', 'Oui, beaucoup', 'Psychologue', 3, NULL, 'manual'),
(20, 7, 'Cela affecte-t-il votre travail ou vos études ?', 'Un peu', 'Psychologue', 1, NULL, 'manual'),
(21, 7, 'Cela affecte-t-il votre travail ou vos études ?', 'Pas vraiment', NULL, 0, NULL, 'manual');