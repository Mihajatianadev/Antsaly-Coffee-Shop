<?php
/** Flat drawings of the menu, used when a product has no picture of its own. */
if (!function_exists('antsaly_art')) {
    function antsaly_art($nom, $categorie = '')
    {
        $n = function_exists('mb_strtolower') ? mb_strtolower((string)$nom, 'UTF-8') : strtolower((string)$nom);
        $ink = '#2A160E';
        $face = static function ($x, $y) use ($ink) {
            return '<g fill="' . $ink . '"><circle cx="' . ($x - 13) . '" cy="' . $y . '" r="4"/><circle cx="' . ($x + 13) . '" cy="' . $y . '" r="4"/></g>'
                . '<path d="M' . ($x - 8) . ' ' . ($y + 10) . 'q8 8 16 0" fill="none" stroke="' . $ink . '" stroke-width="3.5" stroke-linecap="round"/>';
        };
        $steam = '<path class="steam" d="M82 44c-9 10 9 14 0 26M108 34c-9 12 9 18 0 32" fill="none" stroke="#FBF3E4" stroke-width="6" stroke-linecap="round"/>';
        $cup = static function ($body, $drink) use ($face, $steam) {
            return $steam . '<ellipse cx="96" cy="172" rx="70" ry="11" fill="#FBF3E4"/>'
                . '<path d="M140 98h8a22 22 0 0 1 0 44h-14" fill="none" stroke="' . $body . '" stroke-width="12" stroke-linecap="round"/>'
                . '<path d="M46 84h100v34c0 32-22 52-50 52s-50-20-50-52z" fill="' . $body . '"/>'
                . '<ellipse cx="96" cy="84" rx="50" ry="10" fill="' . $drink . '"/>' . $face(96, 118);
        };
        $glass = static function ($drink, $extra) use ($face) {
            return '<path d="M118 22l-14 56" stroke="#E2552C" stroke-width="10" stroke-linecap="round"/>'
                . '<path d="M54 56h84l-12 114a8 8 0 0 1-8 7H74a8 8 0 0 1-8-7z" fill="#FBF3E4"/>'
                . '<path d="M59 80h74l-9 86H68z" fill="' . $drink . '"/>' . $extra . $face(96, 122);
        };
        $has = static function (...$mots) use ($n) {
            foreach ($mots as $mot) if (strpos($n, $mot) !== false) return true;
            return false;
        };

        if ($has('croissant')) {
            $svg = '<path d="M20 128c8-46 40-70 76-70s68 24 76 70c-18 8-30-2-34-12-8 20-26 28-42 28s-34-8-42-28c-4 10-16 20-34 12z" fill="#F2A93B"/>'
                . '<path d="M62 70l-8 46M130 70l8 46" stroke="#C9741F" stroke-width="7" stroke-linecap="round"/>' . $face(96, 98);
        } elseif ($has('mofo', 'galette', 'beignet')) {
            $svg = '<ellipse cx="96" cy="152" rx="76" ry="20" fill="#FBF3E4"/><circle cx="62" cy="126" r="34" fill="#E89A3C"/><circle cx="132" cy="128" r="32" fill="#E89A3C"/><circle cx="96" cy="100" r="42" fill="#F2B45A"/>' . $face(96, 98);
        } elseif ($has('cake', 'gâteau', 'gateau', 'tarte')) {
            $svg = '<path d="M36 92l120-30v94H36z" fill="#F6D189"/><path d="M36 92l120-30v20L36 112z" fill="#FBF3E4"/><path d="M36 136h120v20H36z" fill="#C9741F"/><circle cx="128" cy="56" r="13" fill="#E2552C"/>' . $face(94, 116);
        } elseif ($has('jus', 'baobab', 'smoothie')) {
            $svg = $glass('#F6D189', '<circle cx="138" cy="60" r="24" fill="#BFD28A"/><circle cx="138" cy="60" r="14" fill="#FBF3E4"/>');
        } elseif ($has('thé', 'the ', 'infusion', 'tisane')) {
            $svg = $cup('#BFD28A', '#C9741F') . '<path d="M126 84l18 26" stroke="#2A160E" stroke-width="2.5"/><rect x="136" y="108" width="20" height="24" rx="4" fill="#FBF3E4" transform="rotate(-18 146 120)"/>';
        } elseif ($has('chocolat', 'cacao')) {
            $svg = $cup('#E2552C', '#5A2E1A') . '<rect x="70" y="70" width="18" height="16" rx="6" fill="#FBF3E4"/><rect x="98" y="73" width="18" height="15" rx="6" fill="#F7B9A8"/>';
        } elseif ($has('cappuccino', 'latte', 'lait')) {
            $svg = $cup($has('latte') ? '#F7B9A8' : '#FBF3E4', '#D9A066') . '<path d="M96 90c-22-9-9-16 0-8 9-8 22-1 0 8z" fill="#FBF3E4"/>';
        } elseif ($has('filtre')) {
            $svg = '<path d="M50 30h92l-24 46H74z" fill="#FBF3E4"/><rect x="62" y="74" width="68" height="12" rx="6" fill="#2A160E"/><path d="M58 90h76l8 66a18 18 0 0 1-18 20H68a18 18 0 0 1-18-20z" fill="#FBF3E4"/><path d="M55 120h82l4 36a13 13 0 0 1-13 14H64a13 13 0 0 1-13-14z" fill="#7A3F22"/>' . $face(96, 140);
        } elseif ($categorie === 'Pâtisserie') {
            $svg = '<circle cx="96" cy="104" r="66" fill="#F2A93B"/><circle cx="96" cy="104" r="20" fill="#FBF3E4"/>' . $face(96, 134);
        } else {
            $svg = $cup('#FBF3E4', '#5A2E1A');
        }

        return '<svg class="art" viewBox="0 0 192 192" aria-hidden="true">' . $svg . '</svg>';
    }

    /** Sheet colour that sets each drawing off (the croissant never on caramel, the chocolate never on terracotta). */
    function antsaly_tone($nom)
    {
        $n = function_exists('mb_strtolower') ? mb_strtolower((string)$nom, 'UTF-8') : strtolower((string)$nom);
        $fonds = ['chocolat' => 'caramel', 'latte' => 'expresso', 'cappuccino' => 'pistache', 'croissant' => 'expresso', 'mofo' => 'pistache',
            'jus' => 'terre', 'thé' => 'rose', 'filtre' => 'caramel', 'espresso' => 'terre', 'cake' => 'rose'];
        foreach ($fonds as $mot => $fond) if (strpos($n, $mot) !== false) return $fond;
        return 'terre';
    }

    /** The product picture when it has one, its drawing otherwise. */
    function antsaly_visual(array $produit)
    {
        if (!empty($produit['image'])) {
            return '<img class="art" src="' . htmlspecialchars($produit['image'], ENT_QUOTES, 'UTF-8') . '" alt="">';
        }
        return antsaly_art($produit['nom'] ?? '', $produit['categorie'] ?? '');
    }
}
