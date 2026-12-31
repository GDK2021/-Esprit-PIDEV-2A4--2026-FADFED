<?php
declare(strict_types=1);

// Returns true if the text contains words that suggest an emergency.
function isEmergency(string $text): bool
{
    // lowercase, and turn curly apostrophes into normal ones
    $text = mb_strtolower($text);
    $text = str_replace(['’', '`'], "'", $text);

    $keywords = [
        // French
        'suicide', 'me suicider', 'me tuer', 'en finir avec la vie', 'en finir avec moi',
        'envie de mourir', 'mettre fin à mes jours', 'me faire du mal', 'me scarifier',
        "plus envie de vivre", "plus de raison de vivre",
        // English
        'kill myself', 'end my life', 'want to die', 'hurt myself', 'self-harm', 'self harm',
        "don't want to live", 'suicidal',
        // Arabic
        'انتحار', 'أنتحر', 'انتحر', 'أقتل نفسي', 'اقتل نفسي', 'أريد أن أموت', 'اريد ان اموت',
    ];

    foreach ($keywords as $word) {
        if (mb_strpos($text, $word) !== false) {
            return true;
        }
    }
    return false;
}

// The message shown to the user in an emergency
function emergencyMessage(): string
{
    return "Ce que tu décris est important et tu mérites de l'aide tout de suite. "
         . "Si tu penses à te faire du mal ou si tu es en danger, appelle les urgences (SAMU : 190) "
         . "ou rends-toi aux urgences les plus proches, ou parle immédiatement à une personne de confiance. "
         . "Tu n'es pas seul(e).";
}