<?php

declare(strict_types=1);

// Règles employées par les formulaires ; les autres retombent sur l'anglais.
return [
    'after' => 'Le champ :attribute doit être une date postérieure au :date.',
    'alpha_dash' => 'Le champ :attribute n’accepte que des lettres, des chiffres et des tirets.',
    'array' => 'Le champ :attribute doit être une liste.',
    'between' => [
        'array' => 'Le champ :attribute doit contenir entre :min et :max éléments.',
        'file' => 'Le fichier :attribute doit peser entre :min et :max Ko.',
        'numeric' => 'Le champ :attribute doit être compris entre :min et :max.',
        'string' => 'Le champ :attribute doit contenir entre :min et :max caractères.',
    ],
    'boolean' => 'Le champ :attribute doit être coché ou non.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'current_password' => 'Le mot de passe est incorrect.',
    'date' => 'Le champ :attribute doit être une date valide.',
    'distinct' => 'Le champ :attribute contient un doublon.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'exists' => 'Le choix du champ :attribute n’existe pas.',
    'extensions' => 'Le fichier :attribute doit être au format : :values.',
    'file' => 'Le champ :attribute doit être un fichier.',
    'image' => 'Le fichier :attribute doit être une image.',
    'in' => 'Le choix du champ :attribute n’est pas valide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'array' => 'Le champ :attribute ne peut pas dépasser :max éléments.',
        'file' => 'Le fichier :attribute ne peut pas dépasser :max Ko.',
        'numeric' => 'Le champ :attribute ne peut pas dépasser :max.',
        'string' => 'Le champ :attribute ne peut pas dépasser :max caractères.',
    ],
    'mimes' => 'Le fichier :attribute doit être au format : :values.',
    'mimetypes' => 'Le fichier :attribute doit être au format : :values.',
    'min' => [
        'array' => 'Le champ :attribute doit contenir au moins :min éléments.',
        'file' => 'Le fichier :attribute doit peser au moins :min Ko.',
        'numeric' => 'Le champ :attribute doit être au moins égal à :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'password' => [
        'letters' => 'Le champ :attribute doit contenir au moins une lettre.',
        'mixed' => 'Le champ :attribute doit contenir une majuscule et une minuscule.',
        'numbers' => 'Le champ :attribute doit contenir au moins un chiffre.',
        'symbols' => 'Le champ :attribute doit contenir au moins un symbole.',
        'uncompromised' => 'Ce mot de passe figure dans une fuite de données connue. Choisissez-en un autre.',
    ],
    'regex' => 'Le format du champ :attribute n’est pas valide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'required_with' => 'Le champ :attribute est obligatoire.',
    'same' => 'Les champs :attribute et :other doivent être identiques.',
    'string' => 'Le champ :attribute doit être un texte.',
    'unique' => 'Cette valeur du champ :attribute est déjà utilisée.',
    'uploaded' => 'L’envoi du fichier :attribute a échoué.',
    'url' => 'Le champ :attribute doit être une adresse web valide.',

    'attributes' => [
        'email' => 'adresse e-mail',
        'name' => 'nom',
        'password' => 'mot de passe',
        'current_password' => 'mot de passe actuel',
        'photo' => 'photo',
        'message' => 'message',
        'subject' => 'sujet',
        'phone' => 'téléphone',
    ],
];
