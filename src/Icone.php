<?php
// Icônes de l'application, dessinées au trait (24 × 24).

declare(strict_types=1);

final class Icone
{
    private const TRACES = [
        'burger'      => 'M4 7h16M4 12h16M4 17h16',
        'points'      => 'M5 12h.01M12 12h.01M19 12h.01',
        'fermer'      => 'M6 6l12 12M18 6L6 18',
        'plus'        => 'M12 5v14M5 12h14',
        'liste'       => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
        'objectif'    => 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18M12 7.5a4.5 4.5 0 1 0 0 9a4.5 4.5 0 1 0 0-9M12 12h.01',
        'modifier'    => 'M4 20h4L19 9l-4-4L4 16zM14 6l4 4',
        'graphique'   => 'M3 20h18M6 16v-5M11 16V6M16 16v-8M21 16v-3',
        'imprimer'    => 'M7 9V4h10v5M7 17H5a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-2M7 14h10v6H7z',
        'export'      => 'M12 4v11m0 0l-4-4m4 4l4-4M5 20h14',
        'import'      => 'M12 15V4m0 0L8 8m4-4l4 4M5 20h14',
        'sauvegarde'  => 'M4 5h16v4H4zM6 9v10h12V9M10 13h4',
        'diagnostic'  => 'M3 12h4l3-8 4 16 3-8h4',
        'deconnexion' => 'M14 4H6v16h8M10 12h10m0 0l-3-3m3 3l-3 3',
    ];

    /** Code SVG, purement décoratif : le texte ou aria-label porte le sens. */
    public static function svg(string $nom): string
    {
        $epaisseur = $nom === 'points' ? '3' : '1.75';
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $epaisseur
             . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . self::TRACES[$nom] . '"/></svg>';
    }
}
