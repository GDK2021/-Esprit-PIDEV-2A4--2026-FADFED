<?php

class questionnaire {
    private ?int $id;
    private int $question_id;
    private string $question_text;
    private string $option_text;
    private ?string $specialty;
    private int $weight;
    private ?int $next_question_id;

    public function __construct(
        ?int $id,
        int $question_id,
        string $question_text,
        string $option_text,
        ?string $specialty,
        int $weight,
        ?int $next_question_id
    ) {
        $this->id = $id;
        $this->question_id = $question_id;
        $this->question_text = $question_text;
        $this->option_text = $option_text;
        $this->specialty = $specialty;
        $this->weight = $weight;
        $this->next_question_id = $next_question_id;
    }

    public function __get($prop) {
        return $this->$prop;
    }

    public function __set($prop, $value) {
        $this->$prop = $value;
    }
}