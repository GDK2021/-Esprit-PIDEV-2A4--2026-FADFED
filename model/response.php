<?php

class response {
    private ?int $id;
    private int $user_id;
    private int $question_id;
    private string $answer_text;
    private ?int $questionnaire_id;

    public function __construct(
        ?int $id,
        int $user_id,
        int $question_id,
        string $answer_text,
        ?int $questionnaire_id
    ) {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->question_id = $question_id;
        $this->answer_text = $answer_text;
        $this->questionnaire_id = $questionnaire_id;
    }

    public function __get($prop) {
        return $this->$prop;
    }

    public function __set($prop, $value) {
        $this->$prop = $value;
    }
}